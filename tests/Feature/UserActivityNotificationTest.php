<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetLoan;
use App\Models\Category;
use App\Models\Location;
use App\Models\SystemSetting;
use App\Models\Transfer;
use App\Models\User;
use App\Models\UserActivity;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserActivityNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $staff;
    protected User $pimpinan;
    protected User $peminjam;
    protected Category $category;
    protected Location $location;
    protected Location $targetLocation;
    protected Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        SystemSetting::query()->firstOrCreate([], SystemSetting::defaults());

        $this->admin = User::factory()->create([
            'name' => 'Admin Utama',
            'email' => 'admin@gin.co.id',
            'role' => 'admin',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        $this->staff = User::factory()->create([
            'name' => 'Budi Petugas',
            'email' => 'staff@gin.co.id',
            'role' => 'staff',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        $this->pimpinan = User::factory()->create([
            'name' => 'Jane Pimpinan',
            'email' => 'pimpinan@gin.co.id',
            'role' => 'pimpinan',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        $this->peminjam = User::factory()->create([
            'name' => 'Andi Peminjam',
            'email' => 'peminjam@gin.co.id',
            'role' => 'peminjam',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        $this->category = Category::create([
            'nama' => 'Elektronik',
            'deskripsi' => 'Perangkat IT dan elektronik',
        ]);

        $this->location = Location::create([
            'nama' => 'Ruang Server',
            'gedung' => 'Gedung A',
            'lantai' => '1',
            'ruangan' => '101',
        ]);

        $this->targetLocation = Location::create([
            'nama' => 'Ruang Staff',
            'gedung' => 'Gedung B',
            'lantai' => '2',
            'ruangan' => '201',
        ]);

        $this->vendor = Vendor::create([
            'nama' => 'PT Solusi Teknologi',
            'email' => 'vendor@solusi.com',
            'kontak' => '08123456789',
        ]);
    }

    /**
     * 1. Login & Logout Peminjam tercatat dan muncul pada notifikasi Admin.
     */
    public function test_peminjam_login_and_logout_records_activity(): void
    {
        // 1. Peminjam Login
        $response = $this->post('/login', [
            'email' => 'peminjam@gin.co.id',
            'password' => 'password',
        ]);
        $response->assertRedirect(route('loans.index'));

        $this->assertDatabaseHas('user_activities', [
            'user_id' => $this->peminjam->id,
            'user_role' => 'peminjam',
            'activity_type' => 'login',
            'is_read' => false,
        ]);

        // 2. Peminjam Logout
        $logoutResponse = $this->actingAs($this->peminjam)->post('/logout');
        $logoutResponse->assertRedirect(route('login'));

        $this->assertDatabaseHas('user_activities', [
            'user_id' => $this->peminjam->id,
            'user_role' => 'peminjam',
            'activity_type' => 'logout',
            'is_read' => false,
        ]);

        // 3. Admin melihat notifikasi peminjam pada navbar
        $adminDashboard = $this->actingAs($this->admin)->get(route('dashboard'));
        $adminDashboard->assertStatus(200);
        $adminDashboard->assertSee('Andi Peminjam');
        $adminDashboard->assertSee('Peminjam');
    }

    /**
     * 2. Login & Logout Pimpinan tercatat.
     */
    public function test_pimpinan_login_and_logout_records_activity(): void
    {
        $this->post('/login', [
            'email' => 'pimpinan@gin.co.id',
            'password' => 'password',
        ]);

        $this->assertDatabaseHas('user_activities', [
            'user_id' => $this->pimpinan->id,
            'user_role' => 'pimpinan',
            'activity_type' => 'login',
        ]);

        $this->actingAs($this->pimpinan)->post('/logout');

        $this->assertDatabaseHas('user_activities', [
            'user_id' => $this->pimpinan->id,
            'user_role' => 'pimpinan',
            'activity_type' => 'logout',
        ]);
    }

    /**
     * 3. Login & Logout Petugas (Staff) tercatat.
     */
    public function test_petugas_staff_login_and_logout_records_activity(): void
    {
        $this->post('/login', [
            'email' => 'staff@gin.co.id',
            'password' => 'password',
        ]);

        $this->assertDatabaseHas('user_activities', [
            'user_id' => $this->staff->id,
            'user_role' => 'staff',
            'activity_type' => 'login',
        ]);

        $this->actingAs($this->staff)->post('/logout');

        $this->assertDatabaseHas('user_activities', [
            'user_id' => $this->staff->id,
            'user_role' => 'staff',
            'activity_type' => 'logout',
        ]);
    }

    /**
     * 4. Aktivitas Admin sendiri TIDAK dicatat dalam user_activities.
     */
    public function test_admin_own_activity_is_not_recorded(): void
    {
        $this->post('/login', [
            'email' => 'admin@gin.co.id',
            'password' => 'password',
        ]);

        $this->assertDatabaseMissing('user_activities', [
            'user_role' => 'admin',
        ]);

        $this->actingAs($this->admin)->post('/logout');

        $this->assertDatabaseMissing('user_activities', [
            'user_role' => 'admin',
        ]);
    }

    /**
     * 5. Penambahan data aset oleh Petugas dicatat otomatis.
     */
    public function test_asset_creation_by_staff_records_activity(): void
    {
        $response = $this->actingAs($this->staff)->post(route('assets.store'), [
            'nama_asset' => 'Laptop Dell Latitude 5420',
            'category_id' => $this->category->id,
            'location_id' => $this->location->id,
            'vendor_id' => $this->vendor->id,
            'kondisi' => 'Baik',
            'status' => 'Aktif',
            'harga' => 15000000,
        ]);

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('user_activities', [
            'user_id' => $this->staff->id,
            'user_role' => 'staff',
            'activity_type' => 'create',
        ]);
    }

    /**
     * 6. Pengajuan peminjaman dan pengembalian aset oleh Peminjam dicatat otomatis.
     */
    public function test_loan_request_and_return_by_peminjam_records_activity(): void
    {
        $asset = Asset::create([
            'kode_asset' => 'AST-0099',
            'nama_asset' => 'Proyektor Epson EB-X500',
            'category_id' => $this->category->id,
            'location_id' => $this->location->id,
            'status' => 'Aktif',
            'kondisi' => 'Baik',
            'harga' => 7000000,
        ]);

        // Pengajuan peminjaman
        $loanResponse = $this->actingAs($this->peminjam)->post(route('loans.store'), [
            'asset_id' => $asset->id,
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_rencana_kembali' => now()->addDays(3)->toDateString(),
            'keperluan' => 'Presentasi Proyek Klien',
        ]);
        $loanResponse->assertSessionHasNoErrors();

        $this->assertDatabaseHas('user_activities', [
            'user_id' => $this->peminjam->id,
            'activity_type' => 'loan_request',
        ]);

        $loan = AssetLoan::where('asset_id', $asset->id)->first();
        $this->assertNotNull($loan);

        // Pengembalian aset
        $returnResponse = $this->actingAs($this->peminjam)->put(route('loans.return', $loan), [
            'tanggal_kembali' => now()->toDateString(),
            'kondisi_sesudah' => 'Baik',
            'catatan' => 'Selesai digunakan dalam kondisi baik',
        ]);
        $returnResponse->assertSessionHasNoErrors();

        $this->assertDatabaseHas('user_activities', [
            'user_id' => $this->peminjam->id,
            'activity_type' => 'loan_return',
        ]);
    }

    /**
     * 7. Mutasi oleh Petugas & Approval oleh Pimpinan dicatat otomatis.
     */
    public function test_transfer_and_approval_records_activity(): void
    {
        $asset = Asset::create([
            'kode_asset' => 'AST-0088',
            'nama_asset' => 'PC All-in-One HP',
            'category_id' => $this->category->id,
            'location_id' => $this->location->id,
            'status' => 'Aktif',
            'kondisi' => 'Baik',
            'harga' => 12000000,
        ]);

        // 1. Petugas mengajukan transfer
        $this->actingAs($this->staff)->post(route('transfers.store'), [
            'asset_id' => $asset->id,
            'target_location_id' => $this->targetLocation->id,
            'reason' => 'Dipindahkan ke divisi baru',
        ]);

        $this->assertDatabaseHas('user_activities', [
            'user_id' => $this->staff->id,
            'activity_type' => 'create',
            'activity_title' => 'Pengajuan Mutasi Aset',
        ]);

        $transfer = Transfer::where('asset_id', $asset->id)->first();
        $this->assertNotNull($transfer);

        // 2. Pimpinan menyetujui transfer
        $this->actingAs($this->pimpinan)->put(route('approvals.approve', $transfer));

        $this->assertDatabaseHas('user_activities', [
            'user_id' => $this->pimpinan->id,
            'activity_type' => 'approval',
            'activity_title' => 'Persetujuan Mutasi Aset',
        ]);
    }

    /**
     * 8. Badge unread count & fungsi tandai sudah dibaca (satuan dan massal).
     */
    public function test_unread_badge_and_mark_as_read(): void
    {
        $act1 = UserActivity::create([
            'user_id' => $this->peminjam->id,
            'user_name' => $this->peminjam->name,
            'user_role' => 'peminjam',
            'activity_type' => 'login',
            'activity_title' => 'Login Berhasil',
            'description' => 'Andi berhasil login',
            'is_read' => false,
        ]);

        $act2 = UserActivity::create([
            'user_id' => $this->staff->id,
            'user_name' => $this->staff->name,
            'user_role' => 'staff',
            'activity_type' => 'create',
            'activity_title' => 'Penambahan Data Aset',
            'description' => 'Budi menambah aset',
            'is_read' => false,
        ]);

        $this->assertEquals(2, UserActivity::unread()->count());

        // Tandai 1 dibaca via AJAX
        $response = $this->actingAs($this->admin)->patchJson(route('activity-logs.read', $act1));
        $response->assertStatus(200);
        $response->assertJson(['success' => true, 'unread_count' => 1]);

        $this->assertTrue($act1->fresh()->is_read);
        $this->assertFalse($act2->fresh()->is_read);

        // Tandai semua dibaca via AJAX
        $markAllResponse = $this->actingAs($this->admin)->postJson(route('activity-logs.mark-all-read'));
        $markAllResponse->assertStatus(200);
        $markAllResponse->assertJson(['success' => true, 'unread_count' => 0]);

        $this->assertEquals(0, UserActivity::unread()->count());
    }

    /**
     * 9. Halaman Riwayat Aktivitas Pengguna dapat diakses Admin dengan filter.
     */
    public function test_activity_logs_page_filters_and_search(): void
    {
        UserActivity::create([
            'user_id' => $this->peminjam->id,
            'user_name' => 'Andi Peminjam',
            'user_role' => 'peminjam',
            'activity_type' => 'loan_request',
            'activity_title' => 'Pengajuan Peminjaman',
            'description' => 'Meminjam laptop',
            'is_read' => false,
        ]);

        UserActivity::create([
            'user_id' => $this->staff->id,
            'user_name' => 'Budi Petugas',
            'user_role' => 'staff',
            'activity_type' => 'create',
            'activity_title' => 'Penambahan Data Aset',
            'description' => 'Menambah proyektor',
            'is_read' => true,
        ]);

        // Akses tanpa filter
        $response = $this->actingAs($this->admin)->get(route('activity-logs.index'));
        $response->assertStatus(200);
        $response->assertSee('Riwayat Aktivitas Pengguna');
        $response->assertViewHas('activities', fn ($activities) => $activities->total() === 2);

        // Filter role = peminjam
        $filterRole = $this->actingAs($this->admin)->get(route('activity-logs.index', ['role' => 'peminjam']));
        $filterRole->assertStatus(200);
        $filterRole->assertViewHas('activities', function ($activities) {
            return $activities->total() === 1 && $activities->first()->user_name === 'Andi Peminjam';
        });

        // Filter search = proyektor
        $filterSearch = $this->actingAs($this->admin)->get(route('activity-logs.index', ['search' => 'proyektor']));
        $filterSearch->assertStatus(200);
        $filterSearch->assertViewHas('activities', function ($activities) {
            return $activities->total() === 1 && $activities->first()->user_name === 'Budi Petugas';
        });
    }

    /**
     * 10. Role selain Admin DILARANG mengakses Riwayat Aktivitas Pengguna (403/302).
     */
    public function test_security_non_admin_cannot_access_activity_logs(): void
    {
        // Peminjam -> 403 Forbidden
        $this->actingAs($this->peminjam)->get(route('activity-logs.index'))->assertStatus(403);
        $this->actingAs($this->peminjam)->post(route('activity-logs.mark-all-read'))->assertStatus(403);

        // Staff -> 403 Forbidden
        $this->actingAs($this->staff)->get(route('activity-logs.index'))->assertStatus(403);

        // Pimpinan -> 403 Forbidden
        $this->actingAs($this->pimpinan)->get(route('activity-logs.index'))->assertStatus(403);

        // Guest -> 403 Forbidden (karena dicek oleh role middleware)
        $this->get(route('activity-logs.index'))->assertStatus(403);
    }
}
