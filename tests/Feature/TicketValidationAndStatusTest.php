<?php

namespace Tests\Feature;

use App\Models\Opd;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketValidationAndStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_whitespace_only_ticket_fields_are_rejected_without_persisting(): void
    {
        $operator = $this->createUser('operator@example.test', 'operator');
        $opd = Opd::create(['nama_opd' => 'Dinas Pendidikan']);

        $this->actingAs($operator)
            ->from(route('operator.tickets.create'))
            ->post(route('operator.tickets.store'), [
                'opd_id' => $opd->id,
                'judul' => '   ',
                'uraian' => " \t ",
            ])
            ->assertRedirect(route('operator.tickets.create'))
            ->assertSessionHasErrors([
                'judul' => 'Judul wajib diisi dan tidak boleh hanya berisi spasi.',
                'uraian' => 'Uraian wajib diisi dan tidak boleh hanya berisi spasi.',
            ]);

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_operator_cannot_create_ticket_for_an_unregistered_opd(): void
    {
        $operator = $this->createUser('operator@example.test', 'operator');

        $this->actingAs($operator)
            ->from(route('operator.tickets.create'))
            ->post(route('operator.tickets.store'), [
                'opd_id' => 999,
                'judul' => 'Judul valid',
                'uraian' => 'Uraian valid.',
            ])
            ->assertRedirect(route('operator.tickets.create'))
            ->assertSessionHasErrors([
                'opd_id' => 'OPD yang dipilih tidak terdaftar.',
            ]);

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_valid_ticket_text_is_trimmed_before_it_is_saved(): void
    {
        $opd = Opd::create(['nama_opd' => 'Dinas Pendidikan']);
        $user = $this->createUser('opd@example.test', 'opd', $opd->id);

        $this->actingAs($user)
            ->post(route('opd.tickets.store'), [
                'judul' => '  Perbaikan jaringan  ',
                'uraian' => "  Koneksi tidak stabil.\n",
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tickets', [
            'opd_id' => $opd->id,
            'judul' => 'Perbaikan jaringan',
            'uraian' => 'Koneksi tidak stabil.',
            'status' => Ticket::STATUS_BARU,
        ]);
    }

    public function test_status_changes_one_step_forward_or_backward(): void
    {
        $operator = $this->createUser('operator@example.test', 'operator');
        $opd = Opd::create(['nama_opd' => 'Dinas Pendidikan']);
        $ticket = $this->createTicket($opd, Ticket::STATUS_BARU);
        $ticketShowRoute = route('operator.tickets.show', $ticket);

        $this->actingAs($operator)
            ->from($ticketShowRoute)
            ->patch(route('operator.tickets.update-status', $ticket), [
                'status' => Ticket::STATUS_SELESAI,
            ])
            ->assertRedirect($ticketShowRoute)
            ->assertSessionHasErrors([
                'status' => 'Perubahan status ditolak. Status Baru hanya dapat dilanjutkan ke Diproses.',
            ]);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => Ticket::STATUS_BARU,
        ]);

        $this->from($ticketShowRoute)
            ->patch(route('operator.tickets.update-status', $ticket), [
                'status' => Ticket::STATUS_DIPROSES,
            ])
            ->assertRedirect($ticketShowRoute);

        $this->from($ticketShowRoute)
            ->patch(route('operator.tickets.update-status', $ticket), [
                'status' => Ticket::STATUS_BARU,
            ])
            ->assertRedirect($ticketShowRoute);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => Ticket::STATUS_BARU,
        ]);

        $this->from($ticketShowRoute)
            ->patch(route('operator.tickets.update-status', $ticket), [
                'status' => Ticket::STATUS_DIPROSES,
            ])
            ->assertRedirect($ticketShowRoute);

        $this->from($ticketShowRoute)
            ->patch(route('operator.tickets.update-status', $ticket), [
                'status' => Ticket::STATUS_SELESAI,
            ])
            ->assertRedirect($ticketShowRoute);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => Ticket::STATUS_SELESAI,
        ]);

        $this->from($ticketShowRoute)
            ->patch(route('operator.tickets.update-status', $ticket), [
                'status' => Ticket::STATUS_BARU,
            ])
            ->assertRedirect($ticketShowRoute)
            ->assertSessionHasErrors([
                'status' => 'Perubahan status ditolak. Status Selesai hanya dapat dikembalikan ke Diproses.',
            ]);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => Ticket::STATUS_SELESAI,
        ]);

        $this->from($ticketShowRoute)
            ->patch(route('operator.tickets.update-status', $ticket), [
                'status' => Ticket::STATUS_DIPROSES,
            ])
            ->assertRedirect($ticketShowRoute)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => Ticket::STATUS_DIPROSES,
        ]);

        $this->from($ticketShowRoute)
            ->patch(route('operator.tickets.update-status', $ticket), [
                'status' => Ticket::STATUS_BARU,
            ])
            ->assertRedirect($ticketShowRoute);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => Ticket::STATUS_BARU,
        ]);

        $this->from($ticketShowRoute)
            ->patch(route('operator.tickets.update-status', $ticket), [
                'status' => Ticket::STATUS_DIPROSES,
            ])
            ->assertRedirect($ticketShowRoute);

        $this->from($ticketShowRoute)
            ->patch(route('operator.tickets.update-status', $ticket), [
                'status' => Ticket::STATUS_SELESAI,
            ])
            ->assertRedirect($ticketShowRoute);
    }

    public function test_opd_user_is_forbidden_from_updating_ticket_status(): void
    {
        $opd = Opd::create(['nama_opd' => 'Dinas Pendidikan']);
        $user = $this->createUser('opd@example.test', 'opd', $opd->id);
        $ticket = $this->createTicket($opd, Ticket::STATUS_BARU);

        $this->actingAs($user)
            ->patch(route('operator.tickets.update-status', $ticket), [
                'status' => Ticket::STATUS_DIPROSES,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => Ticket::STATUS_BARU,
        ]);
    }

    public function test_unknown_status_is_rejected_without_changing_the_ticket(): void
    {
        $operator = $this->createUser('operator@example.test', 'operator');
        $opd = Opd::create(['nama_opd' => 'Dinas Pendidikan']);
        $ticket = $this->createTicket($opd, Ticket::STATUS_BARU);

        $this->actingAs($operator)
            ->patch(route('operator.tickets.update-status', $ticket), [
                'status' => 'Ditunda',
            ])
            ->assertSessionHasErrors([
                'status' => 'Status harus salah satu dari Baru, Diproses, atau Selesai.',
            ]);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => Ticket::STATUS_BARU,
        ]);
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

    private function createTicket(Opd $opd, string $status): Ticket
    {
        return Ticket::create([
            'opd_id' => $opd->id,
            'kode_tiket' => 'T-001',
            'judul' => 'Tiket uji',
            'uraian' => 'Uraian tiket uji.',
            'status' => $status,
        ]);
    }
}
