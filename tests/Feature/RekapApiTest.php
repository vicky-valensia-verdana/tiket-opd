<?php

namespace Tests\Feature;

use App\Models\Opd;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekapApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_rekap_requires_an_authenticated_session(): void
    {
        $this->get('/api/rekap')
            ->assertUnauthorized()
            ->assertJson([
                'message' => 'Anda harus login untuk mengakses rekap.',
            ]);
    }

    public function test_opd_user_is_forbidden_from_rekap_endpoint(): void
    {
        $opd = Opd::create(['nama_opd' => 'Dinas Pendidikan']);
        $user = $this->createUser('opd@example.test', 'opd', $opd->id);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'local-password',
        ])->assertRedirect(route('opd.tickets.index'));

        $this->get('/api/rekap')
            ->assertForbidden()
            ->assertJson([
                'message' => 'Akses ditolak. Endpoint ini hanya untuk operator.',
            ]);
    }

    public function test_operator_session_receives_all_opds_with_integer_rekap(): void
    {
        $operator = $this->createUser('operator@example.test', 'operator');
        $sekretariat = Opd::create(['nama_opd' => 'Sekretariat Daerah']);
        $pendidikan = Opd::create(['nama_opd' => 'Dinas Pendidikan']);
        $kesehatan = Opd::create(['nama_opd' => 'Dinas Kesehatan']);

        $this->createTicket($sekretariat, 'T-001', Ticket::STATUS_BARU);
        $this->createTicket($sekretariat, 'T-002', Ticket::STATUS_DIPROSES);
        $this->createTicket($kesehatan, 'T-003', Ticket::STATUS_SELESAI);

        $this->post(route('login.store'), [
            'email' => $operator->email,
            'password' => 'local-password',
        ])->assertRedirect(route('operator.dashboard'));

        $response = $this->get('/api/rekap')->assertOk();

        $this->assertSame([
            [
                'opd' => 'Sekretariat Daerah',
                'baru' => 1,
                'diproses' => 1,
                'selesai' => 0,
                'total' => 2,
            ],
            [
                'opd' => 'Dinas Pendidikan',
                'baru' => 0,
                'diproses' => 0,
                'selesai' => 0,
                'total' => 0,
            ],
            [
                'opd' => 'Dinas Kesehatan',
                'baru' => 0,
                'diproses' => 0,
                'selesai' => 1,
                'total' => 1,
            ],
        ], $response->json());

        foreach ($response->json() as $row) {
            $this->assertIsInt($row['baru']);
            $this->assertIsInt($row['diproses']);
            $this->assertIsInt($row['selesai']);
            $this->assertIsInt($row['total']);
        }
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

    private function createTicket(Opd $opd, string $code, string $status): Ticket
    {
        return Ticket::create([
            'opd_id' => $opd->id,
            'kode_tiket' => $code,
            'judul' => 'Tiket '.$code,
            'uraian' => 'Uraian '.$code,
            'status' => $status,
        ]);
    }
}
