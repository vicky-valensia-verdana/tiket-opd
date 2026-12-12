@extends('layouts.app')

@section('title', 'Detail Tiket '.$ticket->kode_tiket.' | Tiket OPD')
@section('workspace-heading', 'Detail Tiket')

@section('content')
    <section class="content-card">
        <div class="page-heading">
            <div>
                <div class="eyebrow">Detail Pengaduan</div>
                <h1>{{ $ticket->kode_tiket }}</h1>
            </div>
            <span class="status-badge status-badge-large">{{ $ticket->status }}</span>
        </div>

        <dl class="ticket-details">
            <div>
                <dt>OPD Pelapor</dt>
                <dd>{{ $ticket->opd->nama_opd }}</dd>
            </div>
            <div>
                <dt>Judul</dt>
                <dd>{{ $ticket->judul }}</dd>
            </div>
            <div>
                <dt>Uraian</dt>
                <dd class="ticket-description">{{ $ticket->uraian }}</dd>
            </div>
            <div>
                <dt>Dibuat</dt>
                <dd>{{ $ticket->created_at->format('d/m/Y H:i') }}</dd>
            </div>
        </dl>

        <div class="form-actions">
            <a class="button button-secondary" href="{{ route($routePrefix.'.tickets.index') }}">Kembali ke Daftar</a>
        </div>

        @if ($isOperator)
            <section class="status-update">
                <h2>Perbarui Status</h2>
                @if (count($ticket->availableStatusTransitions()) > 0)
                    <p class="muted">Status dapat diubah satu tahap ke depan atau ke belakang.</p>
                    @foreach ($ticket->availableStatusTransitions() as $targetStatus)
                        <form method="POST" action="{{ route('operator.tickets.update-status', $ticket) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ $targetStatus }}">
                            <button class="button button-secondary" type="submit">
                                {{ ($targetStatus === $ticket->previousStatus() ? 'Kembalikan ke' : 'Ubah ke').' '.$targetStatus }}
                            </button>
                        </form>
                    @endforeach
                @else
                    <p class="muted">Status tiket saat ini tidak dapat diubah.</p>
                @endif
            </section>
        @endif
    </section>
@endsection
