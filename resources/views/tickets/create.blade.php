@extends('layouts.app')

@section('title', 'Tambah Tiket | Tiket OPD')
@section('workspace-heading', 'Tambah Tiket')

@section('content')
    <section class="content-card form-card">
        <div class="eyebrow">Pengaduan Baru</div>
        <h1>Tambah Tiket</h1>
        <p class="muted">Isi informasi pengaduan. Status awal tiket akan diatur menjadi Baru.</p>

        <form class="form-stack" method="POST" action="{{ route($routePrefix.'.tickets.store') }}">
            @csrf

            @if ($user->isOperator())
                <div class="form-field">
                    <label for="opd_id">OPD Pelapor</label>
                    <select id="opd_id" name="opd_id" required>
                        <option value="">Pilih OPD</option>
                        @foreach ($opds as $opd)
                            <option value="{{ $opd->id }}" @selected((string) old('opd_id') === (string) $opd->id)>
                                {{ $opd->nama_opd }}
                            </option>
                        @endforeach
                    </select>
                    @error('opd_id')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>
            @else
                <div class="form-field">
                    <span class="field-label">OPD Pelapor</span>
                    <div class="readonly-value">{{ $user->opd->nama_opd }}</div>
                    <span class="field-hint">Identitas OPD diambil dari akun Anda.</span>
                </div>
            @endif

            <div class="form-field">
                <label for="judul">Judul</label>
                <input
                    id="judul"
                    name="judul"
                    type="text"
                    value="{{ old('judul') }}"
                    maxlength="255"
                    required
                    @class(['input-error' => $errors->has('judul')])
                >
                @error('judul')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-field">
                <label for="uraian">Uraian</label>
                <textarea
                    id="uraian"
                    name="uraian"
                    rows="6"
                    required
                    @class(['input-error' => $errors->has('uraian')])
                >{{ old('uraian') }}</textarea>
                @error('uraian')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-actions">
                <a class="button button-secondary" href="{{ route($routePrefix.'.tickets.index') }}">Batal</a>
                <button class="button button-primary" type="submit">Simpan Tiket</button>
            </div>
        </form>
    </section>
@endsection
