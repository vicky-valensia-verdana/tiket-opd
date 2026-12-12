<?php

namespace Tests\Feature;

use App\Models\Opd;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_available_to_guests(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk ke akun Anda');
    }

    public function test_authenticated_operator_is_redirected_to_dashboard_from_login_page(): void
    {
        $operator = $this->createUser('operator@example.test', 'operator');

        $this->actingAs($operator)
            ->get(route('login'))
            ->assertRedirect(route('operator.dashboard'));
    }

    public function test_authenticated_opd_user_is_redirected_to_ticket_list_from_login_page(): void
    {
        $opd = Opd::create(['nama_opd' => 'Dinas Pendidikan']);
        $user = $this->createUser('opd@example.test', 'opd', $opd->id);

        $this->actingAs($user)
            ->get(route('login'))
            ->assertRedirect(route('opd.tickets.index'));
    }

    public function test_operator_is_redirected_to_operator_dashboard_after_login(): void
    {
        $operator = $this->createUser('operator@example.test', 'operator');

        $this->post(route('login.store'), [
            'email' => $operator->email,
            'password' => 'local-password',
        ])
            ->assertRedirect(route('operator.dashboard'))
            ->assertSessionHas('_token');

        $this->assertAuthenticatedAs($operator);
    }

    public function test_opd_user_only_sees_tickets_for_their_opd(): void
    {
        $opd = Opd::create(['nama_opd' => 'Dinas Pendidikan']);
        $otherOpd = Opd::create(['nama_opd' => 'Dinas Kesehatan']);
        $user = $this->createUser('opd@example.test', 'opd', $opd->id);

        Ticket::create([
            'opd_id' => $opd->id,
            'kode_tiket' => 'T-OWN',
            'judul' => 'Tiket milik sendiri',
            'uraian' => 'Detail tiket sendiri.',
            'status' => Ticket::STATUS_BARU,
        ]);
        Ticket::create([
            'opd_id' => $otherOpd->id,
            'kode_tiket' => 'T-OTHER',
            'judul' => 'Tiket milik OPD lain',
            'uraian' => 'Detail tiket OPD lain.',
            'status' => Ticket::STATUS_BARU,
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'local-password',
        ])->assertRedirect(route('opd.tickets.index'));

        $this->get(route('opd.tickets.index'))
            ->assertOk()
            ->assertSee('Tiket milik sendiri')
            ->assertDontSee('Tiket milik OPD lain');
    }

    public function test_operator_cannot_access_opd_ticket_list(): void
    {
        $this->actingAs($this->createUser('operator@example.test', 'operator'))
            ->get(route('opd.tickets.index'))
            ->assertForbidden();
    }

    public function test_logout_ends_the_authenticated_session(): void
    {
        $this->actingAs($this->createUser('operator@example.test', 'operator'))
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    private function createUser(string $email, string $role, ?int $opdId = null): User
    {
        return User::create([
            'name' => 'Test User',
            'email' => $email,
            'password' => 'local-password',
            'role' => $role,
            'opd_id' => $opdId,
        ]);
    }
}
