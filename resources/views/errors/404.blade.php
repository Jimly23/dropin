@extends('layouts.app')

@section('title', '404 Tidak Ditemukan — DropIn')

@section('content')
<div class="mx-auto max-w-md bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 text-center space-y-5">
    <div class="mx-auto inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-600 border border-slate-200">
        <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
        </svg>
    </div>

    <div class="space-y-1.5">
        <p class="text-xs font-mono font-semibold uppercase tracking-wider text-slate-500">HTTP 404 Not Found</p>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Kode Transfer Tidak Ditemukan</h1>
        <p class="text-sm text-slate-600 leading-relaxed">
            Pastikan 4 karakter kode yang Anda masukkan benar, atau kemungkinan transfer sudah terhapus setelah dibaca.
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
