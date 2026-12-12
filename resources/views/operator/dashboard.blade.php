@extends('layouts.app')

@section('title', 'Dashboard Operator | Tiket OPD')
@section('workspace-heading', 'Dashboard Operator')

@section('content')
    <div class="operator-dashboard">
        <section id="overview" class="dashboard-section">
            <div class="dashboard-title">
                <div>
                    <div class="eyebrow">Pusat Pemantauan</div>
                    <h1>Dashboard Operator</h1>
                    <p class="muted">Ringkasan pengaduan dan aktivitas seluruh OPD.</p>
                </div>
                <a class="button button-primary dashboard-create-button" href="{{ route('operator.tickets.create') }}">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M12 5v14M5 12h14"></path>
                    </svg>
                    Tiket Baru
                </a>
            </div>

            <div class="stats-grid">
                <article class="stat-card stat-card-total">
                    <div class="stat-card-heading">
                        <span class="stat-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none">
                                <path d="M5 4.5h14a1.5 1.5 0 0 1 1.5 1.5v3a3 3 0 0 0 0 6v3a1.5 1.5 0 0 1-1.5 1.5H5A1.5 1.5 0 0 1 3.5 18v-3a3 3 0 0 0 0-6v-3A1.5 1.5 0 0 1 5 4.5Z"></path>
                                <path d="M9 8h6M9 12h6M9 16h3"></path>
                            </svg>
                        </span>
                        <span class="stat-label">Total Tiket</span>
                    </div>
                    <strong>{{ $stats['total'] }}</strong>
                    <span class="stat-caption">Seluruh pengaduan</span>
                </article>

                <article class="stat-card stat-card-baru">
                    <div class="stat-card-heading">
                        <span class="stat-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none">
                                <path d="M12 4v16m8-8H4"></path>
                            </svg>
                        </span>
                        <span class="stat-label">Baru</span>
                    </div>
                    <strong>{{ $stats['baru'] }}</strong>
                    <span class="stat-caption">Menunggu ditangani</span>
                </article>

                <article class="stat-card stat-card-diproses">
                    <div class="stat-card-heading">
                        <span class="stat-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none">
                                <path d="M12 3.5a8.5 8.5 0 1 0 8.5 8.5"></path>
                                <path d="M12 7v5l3.5 2"></path>
                                <path d="M16.5 3.5h4v4"></path>
                            </svg>
                        </span>
                        <span class="stat-label">Diproses</span>
                    </div>
                    <strong>{{ $stats['diproses'] }}</strong>
                    <span class="stat-caption">Sedang ditangani</span>
                </article>

                <article class="stat-card stat-card-selesai">
                    <div class="stat-card-heading">
                        <span class="stat-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none">
                                <path d="m5 12.5 4.5 4.5L19 7.5"></path>
                            </svg>
                        </span>
                        <span class="stat-label">Selesai</span>
                    </div>
                    <strong>{{ $stats['selesai'] }}</strong>
                    <span class="stat-caption">Pengaduan terselesaikan</span>
                </article>
            </div>
        </section>

        <section id="ticket-list" class="content-card dashboard-panel">
            <div class="section-heading">
                <div>
                    <div class="eyebrow">Aktivitas Terkini</div>
                    <h2>Tiket Terbaru</h2>
                </div>
                <form class="dashboard-filter" method="GET" action="{{ route('operator.dashboard') }}">
                    <label for="dashboard-status">Status</label>
                    <select id="dashboard-status" name="status">
                        <option value="" @selected($status === null)>Semua Status</option>
                        @foreach (\App\Models\Ticket::STATUS_ORDER as $ticketStatus)
                            <option value="{{ $ticketStatus }}" @selected($status === $ticketStatus)>
                                {{ $ticketStatus }}
                            </option>
                        @endforeach
                    </select>
                    <button class="button button-secondary" type="submit">Terapkan</button>
                </form>
            </div>

            @if ($tickets->isEmpty())
                <div class="empty-state">Tiket tidak ditemukan untuk filter ini.</div>
            @else
                <div class="table-wrap">
                    <table class="dashboard-ticket-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Pengaduan</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tickets as $ticket)
                                <tr>
                                    <td>
                                        <a class="ticket-code-link" href="{{ route('operator.tickets.show', $ticket) }}">
                                            {{ $ticket->kode_tiket }}
                                        </a>
                                    </td>
                                    <td>
                                        <span class="ticket-title">{{ $ticket->judul }}</span>
                                        <span class="table-secondary">{{ $ticket->opd->nama_opd }}</span>
                                    </td>
                                    <td>{{ $ticket->created_at->format('d M Y') }}</td>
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
                                            <a class="text-link" href="{{ route('operator.tickets.show', $ticket) }}">Detail</a>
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

        <section id="opd-recap" class="content-card dashboard-panel">
            <div class="section-heading">
                <div>
                    <div class="eyebrow">Perangkat Daerah</div>
                    <h2>Rekapitulasi OPD</h2>
                </div>
            </div>

            @if (count($opdSummaries) === 0)
                <div class="empty-state">Belum ada OPD terdaftar.</div>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Nama OPD</th>
                                <th>Baru</th>
                                <th>Diproses</th>
                                <th>Selesai</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($opdSummaries as $summary)
                                <tr>
                                    <td><span class="ticket-title">{{ $summary['opd']->nama_opd }}</span></td>
                                    <td>{{ $summary['baru'] }}</td>
                                    <td>{{ $summary['diproses'] }}</td>
                                    <td>{{ $summary['selesai'] }}</td>
                                    <td><strong>{{ $summary['total'] }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
