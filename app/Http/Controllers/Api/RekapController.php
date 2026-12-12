<?php

namespace App\Http\Controllers\Api;

use App\Models\Opd;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class RekapController
{
    public function __invoke(): JsonResponse
    {
        $rekap = Opd::query()
            ->withCount([
                'tickets as baru_count' => fn (Builder $query) => $query->where('status', Ticket::STATUS_BARU),
                'tickets as diproses_count' => fn (Builder $query) => $query->where('status', Ticket::STATUS_DIPROSES),
                'tickets as selesai_count' => fn (Builder $query) => $query->where('status', Ticket::STATUS_SELESAI),
            ])
            ->orderBy('id')
            ->get()
            ->map(static function (Opd $opd): array {
                $baru = (int) $opd->baru_count;
                $diproses = (int) $opd->diproses_count;
                $selesai = (int) $opd->selesai_count;

                return [
                    'opd' => $opd->nama_opd,
                    'baru' => $baru,
                    'diproses' => $diproses,
                    'selesai' => $selesai,
                    'total' => $baru + $diproses + $selesai,
                ];
            })
            ->all();

        return response()->json($rekap);
    }
}
