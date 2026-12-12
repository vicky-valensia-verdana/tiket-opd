<?php

namespace App\Http\Controllers;

use App\Models\Opd;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OperatorDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(Ticket::STATUS_ORDER)],
        ]);
        $status = $validated['status'] ?? null;

        $totals = Ticket::query()
            ->selectRaw(
                'COUNT(*) AS total,
                 COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS baru,
                 COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS diproses,
                 COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS selesai',
                [Ticket::STATUS_BARU, Ticket::STATUS_DIPROSES, Ticket::STATUS_SELESAI]
            )
            ->firstOrFail();

        $stats = [
            'total' => (int) $totals->total,
            'baru' => (int) $totals->baru,
            'diproses' => (int) $totals->diproses,
            'selesai' => (int) $totals->selesai,
        ];

        $opdSummaries = Opd::query()
            ->withCount([
                'tickets as baru_count' => fn (Builder $query) => $query->where('status', Ticket::STATUS_BARU),
                'tickets as diproses_count' => fn (Builder $query) => $query->where('status', Ticket::STATUS_DIPROSES),
                'tickets as selesai_count' => fn (Builder $query) => $query->where('status', Ticket::STATUS_SELESAI),
            ])
            ->orderBy('nama_opd')
            ->get()
            ->map(function (Opd $opd): array {
                $baru = (int) $opd->baru_count;
                $diproses = (int) $opd->diproses_count;
                $selesai = (int) $opd->selesai_count;

                return [
                    'opd' => $opd,
                    'baru' => $baru,
                    'diproses' => $diproses,
                    'selesai' => $selesai,
                    'total' => $baru + $diproses + $selesai,
                ];
            })
            ->all();

        $tickets = Ticket::query()
            ->with('opd:id,nama_opd')
            ->when($status !== null, fn (Builder $query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('operator.dashboard', compact('stats', 'opdSummaries', 'tickets', 'status'));
    }
}
