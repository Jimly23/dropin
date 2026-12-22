@extends('layouts.app')

@section('title', '410 Gone — Transfer Kedaluwarsa — DropIn')

@section('content')
<div class="mx-auto max-w-md bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 text-center space-y-5">
    <div class="mx-auto inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-rose-50 text-rose-600 border border-rose-200">
        <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
    </div>

    <div class="space-y-1.5">
        <p class="text-xs font-mono font-semibold uppercase tracking-wider text-rose-600">HTTP 410 Gone</p>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900">
            @if (($reason ?? 'expired') === 'exhausted')
                Kuota Unduhan Habis
            @else
                Transfer Sudah Kedaluwarsa
            @endif
        </h1>
        <p class="text-sm text-slate-600 leading-relaxed">
            @if (($reason ?? 'expired') === 'exhausted')
                Batas maksimal akses untuk kode ini telah tercapai sehingga kontennya tidak lagi tersedia.
            @else
                Masa berlaku transfer ini telah habis dan kontennya tidak lagi tersedia.
            @endif
        </p>
    </div>

    <a
        href="{{ route('home') }}"
        class="w-full min-h-[46px] inline-flex items-center justify-center rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 transition"
    >
        Kembali ke Halaman Utama
    </a>
</div>
@endsection
