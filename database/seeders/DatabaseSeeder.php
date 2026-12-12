<?php

namespace Database\Seeders;

use App\Models\Opd;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $opds = [];

        foreach ([
            'Sekretariat Daerah',
            'Dinas Pendidikan',
            'Dinas Kesehatan',
        ] as $namaOpd) {
            $opds[$namaOpd] = Opd::updateOrCreate(
                ['nama_opd' => $namaOpd],
                ['nama_opd' => $namaOpd]
            );
        }

        $localPassword = 'abc12345';

        $users = [
            [
                'name' => 'Operator Lokal',
                'email' => 'operator@tiket-opd.test',
                'role' => 'operator',
                'opd_id' => null,
            ],
            [
                'name' => 'Admin Sekretariat Daerah',
                'email' => 'sekretariat@tiket-opd.test',
                'role' => 'opd',
                'opd_id' => $opds['Sekretariat Daerah']->id,
            ],
            [
                'name' => 'Admin Dinas Pendidikan',
                'email' => 'pendidikan@tiket-opd.test',
                'role' => 'opd',
                'opd_id' => $opds['Dinas Pendidikan']->id,
            ],
            [
                'name' => 'Admin Dinas Kesehatan',
                'email' => 'kesehatan@tiket-opd.test',
                'role' => 'opd',
                'opd_id' => $opds['Dinas Kesehatan']->id,
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(
                ['email' => $user['email']],
                [...$user, 'password' => $localPassword]
            );
        }

        $tickets = [
            [
                'kode_tiket' => 'T-001',
                'opd' => 'Sekretariat Daerah',
                'judul' => 'Wi-Fi ruang rapat',
                'uraian' => 'Koneksi terputus saat rapat.',
                'status' => Ticket::STATUS_BARU,
            ],
            [
                'kode_tiket' => 'T-002',
                'opd' => 'Sekretariat Daerah',
                'judul' => 'Layar ruang rapat',
                'uraian' => 'Layar tidak menampilkan gambar.',
                'status' => Ticket::STATUS_DIPROSES,
            ],
            [
                'kode_tiket' => 'T-003',
                'opd' => 'Dinas Pendidikan',
                'judul' => 'Akun operator',
                'uraian' => 'Operator memerlukan akses baru.',
                'status' => Ticket::STATUS_BARU,
            ],
        ];

        foreach ($tickets as $ticket) {
            $opd = $opds[$ticket['opd']];
            unset($ticket['opd']);

            Ticket::updateOrCreate(
                ['kode_tiket' => $ticket['kode_tiket']],
                [...$ticket, 'opd_id' => $opd->id]
            );
        }
    }
}
