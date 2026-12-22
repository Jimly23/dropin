@extends('layouts.app')

@section('title', 'Teks Transfer ' . $code . ' — DropIn')

@section('content')
<div class="mx-auto max-w-2xl bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-8 space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-medium uppercase tracking-wider text-slate-500">Kode Transfer</span>
            <h1 class="text-xl sm:text-2xl font-bold font-mono tracking-wider text-slate-900">{{ $code }}</h1>
        </div>

        <button
            type="button"
            onclick="window.dropInCopyText(@json($textContent), this, 'Salin Teks')"
            class="min-h-[44px] inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 transition cursor-pointer"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
            </svg>
            <span data-copy-label>Salin Teks</span>
        </button>
    </div>

    @if ($wasDestroyed)
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs sm:text-sm text-amber-800">
            <strong>Perhatian:</strong> Teks ini telah otomatis dihapus dari server setelah dibuka. Simpan atau salin isinya sebelum menutup halaman ini.
        </div>
    @else
        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600">
            <span class="rounded-lg bg-slate-100 px-2.5 py-1">Kedaluwarsa: <strong>{{ $expiresAt->format('d M Y H:i') }}</strong></span>
            @if ($remainingDownloads !== null)
                <span class="rounded-lg bg-slate-100 px-2.5 py-1">Sisa kuota baca: <strong>{{ $remainingDownloads }}x</strong></span>
            @endif
        </div>
    @endif

    <div class="rounded-xl border border-slate-200 bg-slate-900 p-4 sm:p-5 overflow-x-auto">
        <pre class="whitespace-pre-wrap break-words font-mono text-sm leading-relaxed text-slate-100 select-all">{{ $textContent }}</pre>
    </div>

    <div class="pt-1 flex justify-between items-center">
        <a href="{{ route('home') }}" class="text-sm font-medium text-indigo-600 hover:underline">
            &larr; Kembali ke Beranda
        </a>
    </div>
</div>
@endsection
