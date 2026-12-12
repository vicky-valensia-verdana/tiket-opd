<?php

namespace Tests\Feature;

use App\Models\Opd;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_can_see_all_tickets_and_filter_by_status(): void
    {
        $operator = $this->createUser('operator@example.test', 'operator');
        $firstOpd = Opd::create(['nama_opd' => 'Dinas Pendidikan']);
        $secondOpd = Opd::create(['nama_opd' => 'Dinas Kesehatan']);
        $this->createTicket($firstOpd, 'T-001', 'Tiket Baru', Ticket::STATUS_BARU);
        $this->createTicket($secondOpd, 'T-002', 'Tiket Diproses', Ticket::STATUS_DIPROSES);

        $this->actingAs($operator)
            ->get(route('operator.tickets.index'))
            ->assertOk()
            ->assertSee('T-001')
            ->assertSee('T-002')
            ->assertSee('Dinas Pendidikan')
            ->assertSee('Dinas Kesehatan');

        $this->get(route('operator.tickets.index', ['status' => Ticket::STATUS_BARU]))
            ->assertOk()
            ->assertSee('T-001')
            ->assertDontSee('T-002');
    }

    public function test_operator_can_reopen_a_completed_ticket_from_the_ticket_list(): void
    {
        $operator = $this->createUser('operator@example.test', 'operator');
        $opd = Opd::create(['nama_opd' => 'Dinas Pendidikan']);
        $ticket = $this->createTicket($opd, 'T-001', 'Tiket selesai', Ticket::STATUS_SELESAI);
        $ticketListRoute = route('operator.tickets.index');

        $this->actingAs($operator)
            ->get($ticketListRoute)
            ->assertOk()
            ->assertSee('Kembalikan ke Diproses');

        $this->from($ticketListRoute)
            ->patch(route('operator.tickets.update-status', $ticket), [
                'status' => Ticket::STATUS_DIPROSES,
            ])
            ->assertRedirect($ticketListRoute)
            ->assertSessionHas('status', 'Status tiket berhasil diubah menjadi Diproses.');

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'status' => Ticket::STATUS_DIPROSES,
        ]);
    }

    public function test_operator_can_choose_the_previous_or_next_status_from_the_ticket_list(): void
    {
        $operator = $this->createUser('operator@example.test', 'operator');
        $opd = Opd::create(['nama_opd' => 'Dinas Pendidikan']);
        $this->createTicket($opd, 'T-001', 'Tiket diproses', Ticket::STATUS_DIPROSES);

        $this->actingAs($operator)
            ->get(route('operator.tickets.index'))
            ->assertOk()
            ->assertSee('Kembalikan ke Baru')
            ->assertSee('Ubah ke Selesai');
    }

    public function test_opd_ticket_list_is_limited_to_its_opd(): void
    {
        $opd = Opd::create(['nama_opd' => 'Dinas Pendidikan']);
        $otherOpd = Opd::create(['nama_opd' => 'Dinas Kesehatan']);
        $user = $this->createUser('pendidikan@example.test', 'opd', $opd->id);
        $this->createTicket($opd, 'T-001', 'Tiket Pendidikan', Ticket::STATUS_BARU);
        $this->createTicket($otherOpd, 'T-002', 'Tiket Kesehatan', Ticket::STATUS_BARU);

        $this->actingAs($user)
            ->get(route('opd.tickets.index'))
            ->assertOk()
            ->assertSee('Tiket Pendidikan')
            ->assertDontSee('Tiket Kesehatan');
    }

    public function test_opd_ticket_creation_uses_authenticated_opd_and_server_status_and_code(): void
    {
        $opd = Opd::create(['nama_opd' => 'Dinas Pendidikan']);
        $otherOpd = Opd::create(['nama_opd' => 'Dinas Kesehatan']);
        $user = $this->createUser('pendidikan@example.test', 'opd', $opd->id);
        $this->createTicket($opd, 'T-001', 'Tiket pertama', Ticket::STATUS_BARU);
        $this->createTicket($opd, 'T-002', 'Tiket kedua', Ticket::STATUS_BARU);
        $this->createTicket($opd, 'T-003', 'Tiket ketiga', Ticket::STATUS_BARU);

        $this->actingAs($user)
            ->get(route('opd.tickets.create'))
            ->assertOk()
            ->assertSee('Dinas Pendidikan')
            ->assertDontSee('name="opd_id"', false);

        $response = $this->actingAs($user)
            ->post(route('opd.tickets.store'), [
                'opd_id' => $otherOpd->id,
                'kode_tiket' => 'T-999',
                'judul' => 'Pengaduan dari OPD sendiri',
                'uraian' => 'Isi pengaduan.',
                'status' => Ticket::STATUS_SELESAI,
            ]);

        $ticket = Ticket::where('judul', 'Pengaduan dari OPD sendiri')->firstOrFail();
        $response->assertRedirect(route('opd.tickets.show', $ticket));

        $this->assertSame('T-004', $ticket->kode_tiket);
        $this->assertSame($opd->id, $ticket->opd_id);
        $this->assertSame(Ticket::STATUS_BARU, $ticket->status);
    }

    public function test_operator_can_create_a_ticket_for_a_selected_opd(): void
    {
        $operator = $this->createUser('operator@example.test', 'operator');
        $opd = Opd::create(['nama_opd' => 'Dinas Kesehatan']);

        $this->actingAs($operator)
            ->get(route('operator.tickets.create'))
            ->assertOk()
            ->assertSee('name="opd_id"', false)
            ->assertSee('Dinas Kesehatan');

        $response = $this->actingAs($operator)
            ->post(route('operator.tickets.store'), [
                'opd_id' => $opd->id,
                'judul' => 'Perangkat rusak',
                'uraian' => 'Perangkat tidak dapat digunakan.',
            ]);

        $ticket = Ticket::firstOrFail();
        $response->assertRedirect(route('operator.tickets.show', $ticket));

        $this->assertSame($opd->id, $ticket->opd_id);
        $this->assertSame('T-001', $ticket->kode_tiket);
        $this->assertSame(Ticket::STATUS_BARU, $ticket->status);
    }

    public function test_opd_cannot_view_another_opds_ticket_but_operator_can(): void
    {
        $opd = Opd::create(['nama_opd' => 'Dinas Pendidikan']);
        $otherOpd = Opd::create(['nama_opd' => 'Dinas Kesehatan']);
        $user = $this->createUser('pendidikan@example.test', 'opd', $opd->id);
        $ticket = $this->createTicket($otherOpd, 'T-001', 'Tiket rahasia', Ticket::STATUS_BARU);

        $this->actingAs($user)
            ->get(route('opd.tickets.show', $ticket))
            ->assertForbidden();

        $this->actingAs($this->createUser('operator@example.test', 'operator'))
            ->get(route('operator.tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Dinas Kesehatan')
            ->assertSee('Tiket rahasia');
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

    private function createTicket(Opd $opd, string $code, string $title, string $status): Ticket
    {
        return Ticket::create([
            'opd_id' => $opd->id,
            'kode_tiket' => $code,
            'judul' => $title,
            'uraian' => 'Uraian '.$title,
            'status' => $status,
        ]);
    }
}
