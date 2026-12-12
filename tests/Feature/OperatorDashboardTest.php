<?php

namespace Tests\Feature;

use App\Models\Opd;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperatorDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_integer_statistics_and_zero_ticket_opds(): void
    {
        $operator = $this->createOperator();
        $opd = Opd::create(['nama_opd' => 'Dinas Pendidikan']);
        $emptyOpd = Opd::create(['nama_opd' => 'Dinas Kesehatan']);

        $this->createTicket($opd, 'T-001', 'Tiket Baru', Ticket::STATUS_BARU);
        $this->createTicket($opd, 'T-002', 'Tiket Diproses', Ticket::STATUS_DIPROSES);
        $this->createTicket($opd, 'T-003', 'Tiket Selesai', Ticket::STATUS_SELESAI);

        $response = $this->actingAs($operator)
            ->get(route('operator.dashboard'))
            ->assertOk()
            ->assertSee('Dinas Pendidikan')
            ->assertSee('Dinas Kesehatan')
            ->assertSee('Tiket Baru')
            ->assertSee('Tiket Diproses')
            ->assertSee('Tiket Selesai');

        $this->assertSame([
            'total' => 3,
            'baru' => 1,
            'diproses' => 1,
            'selesai' => 1,
        ], $response->viewData('stats'));

        $summaries = collect($response->viewData('opdSummaries'));
        $emptySummary = $summaries->first(
            fn (array $summary): bool => $summary['opd']->is($emptyOpd)
        );

        $this->assertSame([
            'baru' => 0,
            'diproses' => 0,
            'selesai' => 0,
            'total' => 0,
        ], [
            'baru' => $emptySummary['baru'],
            'diproses' => $emptySummary['diproses'],
            'selesai' => $emptySummary['selesai'],
            'total' => $emptySummary['total'],
        ]);
        $this->assertIsInt($emptySummary['baru']);
        $this->assertIsInt($emptySummary['total']);
    }

    public function test_dashboard_filters_tickets_by_status(): void
    {
        $operator = $this->createOperator();
        $opd = Opd::create(['nama_opd' => 'Dinas Pendidikan']);
        $this->createTicket($opd, 'T-001', 'Tiket Baru', Ticket::STATUS_BARU);
        $this->createTicket($opd, 'T-002', 'Tiket Selesai', Ticket::STATUS_SELESAI);

        $this->actingAs($operator)
            ->get(route('operator.dashboard', ['status' => Ticket::STATUS_BARU]))
            ->assertOk()
            ->assertSee('T-001')
            ->assertDontSee('T-002');
    }

    public function test_dashboard_shows_empty_message_when_filter_has_no_tickets(): void
    {
        $operator = $this->createOperator();

        $this->actingAs($operator)
            ->get(route('operator.dashboard', ['status' => Ticket::STATUS_SELESAI]))
            ->assertOk()
            ->assertSee('Tiket tidak ditemukan untuk filter ini.');
    }

    private function createOperator(): User
    {
        return User::create([
            'name' => 'Operator Dashboard',
            'email' => 'operator@example.test',
            'password' => 'local-password',
            'role' => 'operator',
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
