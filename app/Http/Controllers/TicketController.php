<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\UpdateTicketStatusRequest;
use App\Models\Opd;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $status = null;

        if ($user->isOperator()) {
            $validated = $request->validate([
                'status' => ['nullable', Rule::in(Ticket::STATUS_ORDER)],
            ]);
            $status = $validated['status'] ?? null;
        }

        $query = Ticket::query()
            ->with('opd:id,nama_opd')
            ->latest();

        if ($user->isOpd()) {
            $query->where('opd_id', $user->opd_id);
        } elseif ($status !== null) {
            $query->where('status', $status);
        }

        $tickets = $query->paginate(15)->withQueryString();
        $routePrefix = $user->isOperator() ? 'operator' : 'opd';

        return view('tickets.index', compact('tickets', 'user', 'status', 'routePrefix'));
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->isOperator() || $user->opd_id !== null, 403, 'Akun OPD belum terhubung ke OPD.');

        $opds = $user->isOperator()
            ? Opd::query()->orderBy('nama_opd')->get(['id', 'nama_opd'])
            : collect();

        return view('tickets.create', [
            'opds' => $opds,
            'routePrefix' => $user->isOperator() ? 'operator' : 'opd',
            'user' => $user,
        ]);
    }

    public function store(StoreTicketRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->isOperator() || $user->opd_id !== null, 403, 'Akun OPD belum terhubung ke OPD.');

        $validated = $request->validated();
        $opdId = $user->isOperator() ? (int) $validated['opd_id'] : (int) $user->opd_id;

        $ticket = DB::transaction(function () use ($validated, $opdId): Ticket {
            Opd::query()->orderBy('id')->lockForUpdate()->firstOrFail();
            Opd::query()->findOrFail($opdId);

            $highestNumber = 0;

            foreach (Ticket::query()->where('kode_tiket', 'like', 'T-%')->pluck('kode_tiket') as $existingCode) {
                if (preg_match('/\AT-(\d+)\z/', $existingCode, $matches) === 1) {
                    $highestNumber = max($highestNumber, (int) $matches[1]);
                }
            }

            return Ticket::create([
                'opd_id' => $opdId,
                'kode_tiket' => sprintf('T-%03d', $highestNumber + 1),
                'judul' => $validated['judul'],
                'uraian' => $validated['uraian'],
                'status' => Ticket::STATUS_BARU,
            ]);
        });

        $routePrefix = $user->isOperator() ? 'operator' : 'opd';

        return redirect()
            ->route($routePrefix.'.tickets.show', $ticket)
            ->with('status', 'Tiket berhasil dibuat.');
    }

    public function show(Request $request, Ticket $ticket): View
    {
        $user = $request->user();
        abort_unless(
            $user->isOperator() || ($user->isOpd() && (int) $user->opd_id === (int) $ticket->opd_id),
            403,
            'Anda tidak memiliki akses ke tiket ini.'
        );

        $ticket->load('opd:id,nama_opd');

        return view('tickets.show', [
            'ticket' => $ticket,
            'routePrefix' => $user->isOperator() ? 'operator' : 'opd',
            'isOperator' => $user->isOperator(),
        ]);
    }

    public function updateStatus(UpdateTicketStatusRequest $request, Ticket $ticket): RedirectResponse
    {
        $newStatus = $request->validated()['status'];

        $ticket = DB::transaction(function () use ($ticket, $newStatus): Ticket {
            $lockedTicket = Ticket::query()->lockForUpdate()->findOrFail($ticket->getKey());

            if (! $lockedTicket->canTransitionTo($newStatus)) {
                $nextStatus = $lockedTicket->nextStatus();
                $previousStatus = $lockedTicket->previousStatus();
                $message = $nextStatus === null
                    ? ($previousStatus !== null
                        ? "Perubahan status ditolak. Status {$lockedTicket->status} hanya dapat dikembalikan ke {$previousStatus}."
                        : 'Status tiket saat ini tidak valid dan tidak dapat diubah.')
                    : "Perubahan status ditolak. Status {$lockedTicket->status} hanya dapat dilanjutkan ke {$nextStatus}.";

                throw ValidationException::withMessages(['status' => $message]);
            }

            $lockedTicket->update(['status' => $newStatus]);

            return $lockedTicket;
        });

        return back()
            ->with('status', "Status tiket berhasil diubah menjadi {$ticket->status}.");
    }
}
