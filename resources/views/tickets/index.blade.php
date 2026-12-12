@extends('layouts.app')

@section('title', 'Daftar Tiket | Tiket OPD')
@section('workspace-heading', 'Daftar Tiket')

@section('content')
    <section class="content-card">
        <div class="page-heading">
            <div>
                <div class="eyebrow">{{ $user->isOperator() ? 'Operator' : 'Ruang OPD' }}</div>
                <h1>Daftar Tiket</h1>
                <p class="muted">
                    {{ $user->isOperator() ? 'Pantau tiket dari seluruh OPD.' : 'Daftar tiket yang dilaporkan oleh OPD Anda.' }}
                </p>
            </div>
            <a class="button button-primary" href="{{ route($routePrefix.'.tickets.create') }}">Tambah Tiket</a>
        </div>

        @if ($user->isOperator())
            <form class="filter-bar" method="GET" action="{{ route($routePrefix.'.tickets.index') }}">
                <label for="status">Filter status</label>
                <select id="status" name="status">
                    <option value="" @selected($status === null)>Semua Status</option>
                    @foreach (\App\Models\Ticket::STATUS_ORDER as $ticketStatus)
                        <option value="{{ $ticketStatus }}" @selected($status === $ticketStatus)>
                            {{ $ticketStatus }}
                        </option>
                    @endforeach
                </select>
                <button class="button button-secondary" type="submit">Terapkan</button>
                @if ($status !== null)
                    <a class="text-link" href="{{ route($routePrefix.'.tickets.index') }}">Hapus filter</a>
                @endif
            </form>
        @endif

        @if ($tickets->isEmpty())
            <div class="empty-state">Belum ada tiket untuk ditampilkan.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Kode Tiket</th>
                            @if ($user->isOperator())
                                <th>Nama OPD</th>
                            @endif
                            <th>Judul</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tickets as $ticket)
                            <tr>
                                <td>{{ $ticket->kode_tiket }}</td>
                                @if ($user->isOperator())
                                    <td>{{ $ticket->opd->nama_opd }}</td>
                                @endif
                                <td>{{ $ticket->judul }}</td>
                                <td>
                                    <span @class([
                                        'status-badge',
                                        'status-baru' => $ticket->status === \App\Models\Ticket::STATUS_BARU,
                                        'status-diproses' => $ticket->status === \App\Models\Ticket::STATUS_DIPROSES,
                                        'status-selesai' => $ticket->status === \App\Models\Ticket::STATUS_SELESAI,
                                    ])>{{ $ticket->status }}</span>
                                </td>
                                <td>
                                    <div class="ticket-actions">
                                        <a class="text-link" href="{{ route($routePrefix.'.tickets.show', $ticket) }}">Detail</a>
                                        @if ($user->isOperator())
                                            @foreach ($ticket->availableStatusTransitions() as $targetStatus)
                                                <form method="POST" action="{{ route('operator.tickets.update-status', $ticket) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="{{ $targetStatus }}">
                                                    <button class="status-action" type="submit">
                                                        {{ ($targetStatus === $ticket->previousStatus() ? 'Kembalikan ke' : 'Ubah ke').' '.$targetStatus }}
                                                    </button>
                                                </form>
                                            @endforeach
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($tickets->hasPages())
                <nav class="pagination" aria-label="Navigasi halaman tiket">
                    @if ($tickets->onFirstPage())
                        <span class="pagination-disabled">Sebelumnya</span>
                    @else
                        <a href="{{ $tickets->previousPageUrl() }}">Sebelumnya</a>
                    @endif

                    <span>Halaman {{ $tickets->currentPage() }} dari {{ $tickets->lastPage() }}</span>

                    @if ($tickets->hasMorePages())
                        <a href="{{ $tickets->nextPageUrl() }}">Berikutnya</a>
                    @else
                        <span class="pagination-disabled">Berikutnya</span>
                    @endif
                </nav>
            @endif
        @endif
    </section>
@endsection
