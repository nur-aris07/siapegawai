<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiapegawaiPublicNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_login_instead_of_private_progress_link(): void
    {
        foreach (['/', '/latihan-gratis', '/bank-soal'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('href="' . route('login') . '">Masuk</a>', false)
                ->assertDontSee('Progres saya');
        }
    }

    public function test_active_participant_gets_participant_dashboard_link(): void
    {
        $user = User::factory()->create(['role' => 'participant', 'status' => 'active']);

        $this->actingAs($user)->get('/latihan-gratis')
            ->assertOk()
            ->assertSee('href="' . route('dashboard') . '">Dashboard peserta</a>', false)
            ->assertDontSee('Panel admin');
    }

    public function test_pending_participant_gets_activation_status_link(): void
    {
        $user = User::factory()->create(['role' => 'participant', 'status' => 'pending']);

        $this->actingAs($user)->get('/bank-soal')
            ->assertOk()
            ->assertSee('href="' . route('registration.status') . '">Status aktivasi</a>', false)
            ->assertDontSee('Panel admin');
    }

    public function test_demo_take_has_no_global_navigation_for_any_account_state(): void
    {
        $this->get('/latihan-gratis/kerjakan')->assertOk()
            ->assertSee('f5-assessment-focus')->assertSee('demo-timer')
            ->assertSee('demo-submit')->assertDontSee('class="site-header"', false)
            ->assertDontSee('class="site-footer"', false)->assertDontSee('class="task-back"', false);
        foreach ([['participant', 'active'], ['participant', 'pending'], ['superadmin', 'active']] as [$role, $status]) {
            $this->actingAs(User::factory()->create(['role' => $role, 'status' => $status]))
                ->get('/latihan-gratis/kerjakan')->assertOk()->assertSee('demo-timer')
                ->assertDontSee('id="main-nav"', false)->assertDontSee('class="task-back"', false);
        }
    }

    public function test_admin_gets_explicit_admin_panel_link(): void
    {
        $user = User::factory()->create(['role' => 'superadmin', 'status' => 'active']);

        $this->actingAs($user)->get('/latihan-gratis')
            ->assertOk()
            ->assertSee('href="' . route('admin.dashboard') . '">Panel admin</a>', false)
            ->assertDontSee('Progres saya');
    }
}
