<?php

namespace Tests\Feature;

use App\Models\LogAktivitas;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class WebAuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        RateLimiter::clear('staf@tanjungbaru.test|127.0.0.1');
        RateLimiter::clear('kades@tanjungbaru.test|127.0.0.1');
    }

    public function test_guest_is_redirected_to_login_when_accessing_dashboard(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/admin/profil')->assertRedirect(route('login'));
        $this->get('/')->assertRedirect(route('login'));

        $loginPage = $this->get('/login');
        $loginPage->assertOk()
            ->assertSee('Masuk ke Portal Admin')
            ->assertSee('Desa Tanjung Baru');

        $this->assertNoExternalCdnLinks($loginPage->getContent());
    }

    public function test_staf_desa_and_kepala_desa_can_login_with_session_regeneration_and_audit_log(): void
    {
        foreach (['staf@tanjungbaru.test', 'kades@tanjungbaru.test'] as $email) {
            $user = User::where('email', $email)->firstOrFail();
            $this->assertNull($user->last_login_at);

            $this->get('/login')->assertOk();
            $oldSessionId = session()->getId();

            $response = $this->post('/login', [
                'email' => $email,
                'password' => 'Simulasi123!',
            ]);

            $response->assertRedirect(route('admin.dashboard'));
            $this->assertAuthenticatedAs($user);
            $this->assertNotSame($oldSessionId, session()->getId());

            $user->refresh();
            $this->assertNotNull($user->last_login_at);

            $this->assertDatabaseHas('log_aktivitas', [
                'user_id' => $user->id,
                'aksi' => 'auth.login',
                'entitas' => 'autentikasi',
                'entitas_id' => $user->id,
            ]);

            $dashboard = $this->get('/admin/dashboard');
            $dashboard->assertOk()
                ->assertSee('Dashboard Operasional')
                ->assertSee('REQ-2026-0001')
                ->assertSee('ADU-2026-0001');

            $this->assertNoExternalCdnLinks($dashboard->getContent());

            $this->post('/logout')->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_invalid_password_is_rejected_and_rate_limiting_triggers_after_5_attempts(): void
    {
        $email = 'staf@tanjungbaru.test';

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $response = $this->from('/login')->post('/login', [
                'email' => $email,
                'password' => 'SalahPassword999!',
            ]);

            $response->assertRedirect('/login')
                ->assertSessionHasErrors('email');
            $this->assertGuest();

            $errorMessage = session('errors')->first('email');
            $this->assertStringContainsString('tidak sesuai', $errorMessage);
        }

        // 6th attempt should hit rate limit even with valid password
        $throttled = $this->from('/login')->post('/login', [
            'email' => $email,
            'password' => 'Simulasi123!',
        ]);

        $throttled->assertRedirect('/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $throttleMessage = session('errors')->first('email');
        $this->assertStringContainsString('Terlalu banyak percobaan masuk', $throttleMessage);
    }

    public function test_masyarakat_and_rt_kadus_are_blocked_from_web_admin_login(): void
    {
        foreach (['warga1@tanjungbaru.test', 'kadus1@tanjungbaru.test'] as $email) {
            $response = $this->from('/login')->post('/login', [
                'email' => $email,
                'password' => 'Simulasi123!',
            ]);

            $response->assertRedirect('/login')
                ->assertSessionHasErrors('email');
            $this->assertGuest();

            $message = session('errors')->first('email');
            $this->assertStringContainsString('Aplikasi Mobile Android', $message);
        }
    }

    public function test_inactive_and_pending_accounts_cannot_login(): void
    {
        // Pending account (menunggu)
        $pendingResponse = $this->from('/login')->post('/login', [
            'email' => 'wargabaru@tanjungbaru.test',
            'password' => 'Simulasi123!',
        ]);
        $pendingResponse->assertRedirect('/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringContainsString('menunggu verifikasi', session('errors')->first('email'));

        // Deactivated staff account (nonaktif)
        $staf = User::where('email', 'staf@tanjungbaru.test')->firstOrFail();
        $staf->update(['status_akun' => User::STATUS_NONAKTIF]);

        $nonaktifResponse = $this->from('/login')->post('/login', [
            'email' => $staf->email,
            'password' => 'Simulasi123!',
        ]);
        $nonaktifResponse->assertRedirect('/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringContainsString('nonaktif', session('errors')->first('email'));
    }

    public function test_rbac_blocks_staf_desa_from_kades_only_routes_and_allows_kepala_desa(): void
    {
        $staf = User::where('email', 'staf@tanjungbaru.test')->firstOrFail();
        $kades = User::where('email', 'kades@tanjungbaru.test')->firstOrFail();

        $kadesOnlyRoutes = [
            '/admin/persetujuan',
            '/admin/log-aktivitas',
        ];

        foreach ($kadesOnlyRoutes as $uri) {
            $stafResponse = $this->actingAs($staf)->get($uri);
            $stafResponse->assertStatus(403)
                ->assertSee('Anda Tidak Memiliki Hak Akses');
            $this->assertNoExternalCdnLinks($stafResponse->getContent());

            $kadesResponse = $this->actingAs($kades)->get($uri);
            $kadesResponse->assertOk();
        }

        // UC-19: Manajemen Pengguna dapat diakses Staf Desa & Kepala Desa,
        // namun akun Kepala Desa dilindungi 403 dari modifikasi Staf Desa.
        $this->actingAs($staf)->get('/admin/pengguna')->assertOk();
        $this->actingAs($kades)->get('/admin/pengguna')->assertOk();

        $this->actingAs($staf)->get('/admin/pengguna/'.$kades->id.'/ubah')->assertStatus(403);
        $this->actingAs($staf)->put('/admin/pengguna/'.$kades->id, [
            'nama' => 'Coba Ubah Kades',
            'email' => $kades->email,
            'role' => User::ROLE_STAF_DESA,
            'status_akun' => User::STATUS_NONAKTIF,
        ])->assertStatus(403);
        $this->actingAs($staf)->post('/admin/pengguna/'.$kades->id.'/toggle-status')->assertStatus(403);
        $this->assertSame(User::ROLE_KEPALA_DESA, $kades->fresh()->role);
        $this->assertSame(User::STATUS_AKTIF, $kades->fresh()->status_akun);
    }

    public function test_admin_can_update_profile_and_password_with_audit_logs(): void
    {
        $staf = User::where('email', 'staf@tanjungbaru.test')->firstOrFail();

        $this->actingAs($staf)->get('/admin/profil')
            ->assertOk()
            ->assertSee('Pengaturan Profil Akun');

        $profileResponse = $this->actingAs($staf)->put('/admin/profil', [
            'nama' => 'Rina Kartika Sari [DATA SIMULASI]',
            'no_hp' => '081299887766',
        ]);

        $profileResponse->assertRedirect(route('admin.profil.edit'))
            ->assertSessionHas('toast_success');

        $staf->refresh();
        $this->assertSame('Rina Kartika Sari [DATA SIMULASI]', $staf->nama);
        $this->assertSame('081299887766', $staf->no_hp);
        $this->assertDatabaseHas('log_aktivitas', [
            'user_id' => $staf->id,
            'aksi' => 'profil.diperbarui',
            'entitas' => 'profil',
        ]);

        // Wrong current password should fail
        $this->actingAs($staf)->from('/admin/profil')->put('/admin/profil/password', [
            'current_password' => 'PasswordSalah!',
            'password' => 'BaruAman2026!',
            'password_confirmation' => 'BaruAman2026!',
        ])->assertRedirect('/admin/profil')
            ->assertSessionHasErrors('current_password');

        // Valid password change
        $passwordResponse = $this->actingAs($staf)->put('/admin/profil/password', [
            'current_password' => 'Simulasi123!',
            'password' => 'BaruAman2026!',
            'password_confirmation' => 'BaruAman2026!',
        ]);

        $passwordResponse->assertRedirect(route('admin.profil.edit'))
            ->assertSessionHas('toast_success');

        $staf->refresh();
        $this->assertTrue(Hash::check('BaruAman2026!', $staf->password));
        $this->assertDatabaseHas('log_aktivitas', [
            'user_id' => $staf->id,
            'aksi' => 'profil.ubah_password',
            'entitas' => 'profil',
        ]);
    }

    public function test_logout_invalidates_session_logs_activity_and_redirects_to_login(): void
    {
        $kades = User::where('email', 'kades@tanjungbaru.test')->firstOrFail();

        $this->actingAs($kades)->get('/admin/dashboard')->assertOk();
        $sessionIdBeforeLogout = session()->getId();

        $response = $this->post('/logout');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNotSame($sessionIdBeforeLogout, session()->getId());

        $this->assertTrue(
            LogAktivitas::where('user_id', $kades->id)
                ->where('aksi', 'auth.logout')
                ->where('entitas', 'autentikasi')
                ->exists()
        );
    }

    private function assertNoExternalCdnLinks(string $html): void
    {
        foreach ([
            'fonts.googleapis.com',
            'fonts.gstatic.com',
            'fonts.bunny.net',
            'cdn.jsdelivr.net',
            'unpkg.com',
            'cdnjs.cloudflare.com',
        ] as $cdn) {
            $this->assertStringNotContainsString($cdn, $html, "Tautan CDN eksternal '{$cdn}' ditemukan pada HTML ter-render.");
        }
    }
}
