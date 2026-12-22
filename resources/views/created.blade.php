@extends('layouts.app')

@section('title', 'Kode Transfer ' . $transfer->code . ' — DropIn')

@section('content')
<div class="mx-auto max-w-xl bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 text-center space-y-6">
    <div class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3.5 py-1 text-xs font-semibold text-emerald-700 border border-emerald-200">
        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
        Transfer Siap Diambil
    </div>

    <div>
        <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Kode Akses 4 Karakter</p>
        <div class="mt-2 inline-flex items-center justify-center rounded-2xl bg-slate-900 px-8 py-4 shadow-sm">
            <span class="font-mono text-4xl sm:text-5xl font-bold tracking-[0.35em] text-white select-all">{{ $transfer->code }}</span>
        </div>
    </div>

    <div class="flex flex-col sm:flex-row gap-3 justify-center">
        <button
            type="button"
            onclick="window.dropInCopyText(@json($transfer->code), this, 'Salin Kode')"
            class="min-h-[46px] inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 transition cursor-pointer"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
            </svg>
            <span data-copy-label>Salin Kode</span>
        </button>

        <button
            type="button"
            onclick="window.dropInCopyText(@json($shareUrl), this, 'Salin Link')"
            class="min-h-[46px] inline-flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition cursor-pointer"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
            </svg>
            <span data-copy-label>Salin Link</span>
        </button>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5 flex flex-col items-center gap-3">
        <div class="rounded-xl bg-white p-3 shadow-xs border border-slate-200/80">
            {!! $qrSvg !!}
        </div>
        <p class="text-xs text-slate-500 break-all">
            Scan QR atau buka: <a href="{{ $shareUrl }}" class="font-medium text-indigo-600 hover:underline">{{ $shareUrl }}</a>
        </p>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-left text-xs">
        <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3">
            <span class="block text-slate-500">Jenis</span>
            <span class="mt-0.5 block font-semibold text-slate-900">
                {{ $transfer->type === 'file' ? 'File (' . $transfer->formattedFileSize() . ')' : 'Teks' }}
            </span>
        </div>
        <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3">
            <span class="block text-slate-500">Kedaluwarsa</span>
            <span class="mt-0.5 block font-semibold text-slate-900">{{ $transfer->expires_at->format('d M Y H:i') }}</span>
        </div>
        <div class="col-span-2 sm:col-span-1 rounded-xl bg-slate-50 border border-slate-200/80 p-3">
            <span class="block text-slate-500">Batas Akses</span>
            <span class="mt-0.5 block font-semibold text-slate-900">
                @if ($transfer->burn_after_read)
                    Burn After Read (1x)
                @elseif ($transfer->max_downloads)
                    Maks {{ $transfer->max_downloads }}x
                @else
                    Tanpa batas kuota
                @endif
            </span>
        </div>
    </div>

    <div class="pt-2">
        <a href="{{ route('home') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900 hover:underline">
            &larr; Kirim teks atau file lainnya
        </a>
    </div>
</div>
@endsection
