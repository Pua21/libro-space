<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use App\Models\User;
use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\DendaPembayaran;

class LibroSpaceEndToEndTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_unauthenticated_users_cannot_access_protected_portals()
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/penjaga')->assertRedirect(route('login'));
        $this->get('/anggota-portal')->assertRedirect(route('login'));
        $this->postJson('/penjaga/api/loan', [])->assertStatus(401);
        $this->postJson('/anggota/api/extend', [])->assertStatus(401);
    }

    public function test_inactive_user_cannot_login()
    {
        $response = $this->postJson('/login', [
            'username' => 'AGT-DEMO-005',
            'password' => 'Anggota2026!',
            'role' => 'anggota',
        ]);

        $response->assertStatus(403)
            ->assertJson(['success' => false]);
        $this->assertGuest();
    }

    public function test_public_registration_rejects_penjaga_and_allows_anggota()
    {
        $reject = $this->postJson('/register', [
            'role' => 'penjaga',
            'name' => 'Penjaga Illegal',
            'username' => 'penjaga.illegal',
            'email' => 'illegal@example.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'no_telepon' => '08123456789',
            'jabatan' => 'Staf',
            'divisi' => 'Sirkulasi',
        ]);
        $reject->assertStatus(422);

        $ok = $this->postJson('/register', [
            'role' => 'anggota',
            'name' => 'Mahasiswa Baru',
            'username' => 'mhs.baru',
            'email' => 'mhs.baru@example.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'no_telepon' => '081299988877',
            'tipe_anggota' => 'mahasiswa',
            'jurusan_unit' => 'Sistem Informasi',
        ]);
        $ok->assertStatus(200)->assertJson(['success' => true, 'role' => 'anggota']);
        $this->assertAuthenticated();
    }

    public function test_rbac_blocks_cross_role_access()
    {
        $anggota = User::where('username', 'AGT-DEMO-001')->firstOrFail();
        $penjaga = User::where('username', 'penjaga_demo')->firstOrFail();
        $admin = User::where('username', 'admin.utama')->firstOrFail();

        $this->actingAs($anggota)->get('/dashboard')->assertStatus(403);
        $this->actingAs($anggota)->get('/penjaga')->assertStatus(403);
        $this->actingAs($anggota)->get('/anggota-portal')->assertStatus(200);

        $this->actingAs($penjaga)->get('/dashboard')->assertStatus(403);
        $this->actingAs($penjaga)->get('/penjaga')->assertStatus(200);

        $this->actingAs($admin)->get('/dashboard')->assertStatus(200);
        $this->actingAs($admin)->get('/penjaga')->assertStatus(200);
        $this->actingAs($admin)->get('/anggota-portal')->assertStatus(200);
    }

    public function test_anggota_cannot_extend_another_members_loan_idor_protection()
    {
        $rina = User::where('username', 'AGT-DEMO-001')->firstOrFail();
        $dimasLoan = Peminjaman::where('kode_transaksi', 'PJ-DEMO-004')->firstOrFail();

        $this->actingAs($rina)
            ->postJson('/anggota/api/extend', ['loanId' => $dimasLoan->kode_transaksi])
            ->assertStatus(403);
    }

    public function test_end_to_end_circulation_loan_extend_return_and_fine_payment()
    {
        $penjaga = User::where('username', 'penjaga_demo')->firstOrFail();
        $member = Anggota::where('no_anggota', 'AGT-0001')->firstOrFail();
        $book = Buku::where('kode_buku', 'BK-001')->firstOrFail();
        $initialStock = $book->stok_tersedia;

        // 1. Penjaga creates loan
        $loanRes = $this->actingAs($penjaga)->postJson('/penjaga/api/loan', [
            'memberId' => $member->no_anggota,
            'bookIds' => [$book->kode_buku],
        ]);
        $loanRes->assertStatus(200)->assertJson(['success' => true]);
        $loanCode = $loanRes->json('codes.0');
        $this->assertNotEmpty($loanCode);
        $this->assertEquals($initialStock - 1, $book->fresh()->stok_tersedia);

        // 2. Penjaga extends loan
        $extendRes = $this->actingAs($penjaga)->postJson('/penjaga/api/extend', [
            'loanId' => $loanCode,
        ]);
        $extendRes->assertStatus(200)->assertJson(['success' => true]);
        $this->assertEquals(1, Peminjaman::where('kode_transaksi', $loanCode)->value('jumlah_perpanjangan'));

        // 3. Penjaga processes return with rusak_ringan -> triggers fine from PengaturanSistem (50000)
        $returnRes = $this->actingAs($penjaga)->postJson('/penjaga/api/return', [
            'loanId' => $loanCode,
            'condition' => 'rusak_ringan',
            'notes' => 'Sampul terlipat',
        ]);
        $returnRes->assertStatus(200)->assertJson(['success' => true, 'totalFine' => 50000]);
        $fineCode = $returnRes->json('fineId');
        $this->assertNotEmpty($fineCode);

        // 4. Reject underpayment
        $this->actingAs($penjaga)->postJson('/penjaga/api/fine', [
            'fineId' => $fineCode,
            'method' => 'Tunai',
            'tender' => 10000,
        ])->assertStatus(422);

        // 5. Pay fine properly
        $this->actingAs($penjaga)->postJson('/penjaga/api/fine', [
            'fineId' => $fineCode,
            'method' => 'Tunai',
            'tender' => 50000,
        ])->assertStatus(200)->assertJson(['success' => true]);
        $this->assertEquals('lunas', DendaPembayaran::where('no_kuitansi', $fineCode)->value('status_bayar'));

        // 6. Reject double payment
        $this->actingAs($penjaga)->postJson('/penjaga/api/fine', [
            'fineId' => $fineCode,
            'method' => 'Tunai',
            'tender' => 50000,
        ])->assertStatus(422);
    }

    public function test_anggota_portal_generates_notifications_and_updates_password()
    {
        $rina = User::where('username', 'AGT-DEMO-001')->firstOrFail();

        $stateRes = $this->actingAs($rina)->getJson('/anggota/api/state');
        $stateRes->assertStatus(200)->assertJson(['success' => true]);
        $this->assertNotEmpty($stateRes->json('state.notices'));

        // Change password
        $this->actingAs($rina)->postJson('/anggota/api/password', [
            'old_password' => 'Anggota2026!',
            'new_password' => 'NewPass2026!',
            'new_password_confirmation' => 'NewPass2026!',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertTrue(Hash::check('NewPass2026!', $rina->fresh()->password));
    }
}
