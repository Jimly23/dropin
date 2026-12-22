@extends('layouts.app')

@section('title', 'Unduh ' . $originalName . ' — DropIn')

@section('content')
<div class="mx-auto max-w-xl bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-6">
    <div class="flex items-start gap-4">
        <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 border border-indigo-100">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
        </span>
        <div class="min-w-0 flex-1">
            <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Kode {{ $code }} &bull; Siap Diunduh</p>
            <h1 class="mt-1 text-lg sm:text-xl font-bold text-slate-900 break-words">{{ $originalName }}</h1>
            <p class="mt-1 text-xs text-slate-500">{{ $formattedSize }} &bull; {{ $mimeType }}</p>
        </div>
    </div>

    @if ($burnAfterRead)
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs sm:text-sm text-amber-800">
            <strong>Burn After Reading aktif:</strong> File ini akan langsung dihapus permanen dari server setelah Anda mengunduhnya.
        </div>
    @endif

    <div class="grid grid-cols-2 gap-3 text-xs">
        <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3">
            <span class="block text-slate-500">Kedaluwarsa</span>
            <span class="mt-0.5 block font-semibold text-slate-900">{{ $expiresAt->format('d M Y H:i') }}</span>
        </div>
        <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3">
            <span class="block text-slate-500">Sisa Kuota Unduh</span>
            <span class="mt-0.5 block font-semibold text-slate-900">
                @if ($burnAfterRead)
                    1x (Sekali unduh)
                @elseif ($remainingDownloads !== null)
                    {{ $remainingDownloads }}x dari {{ $maxDownloads }}x
                @else
                    Tak terbatas
                @endif
            </span>
        </div>
    </div>

    <a
        href="{{ route('transfers.download', ['code' => $code]) }}"
        class="w-full min-h-[48px] inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 active:scale-[0.99] transition"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
        </svg>
        <span>Unduh File Sekarang</span>
    </a>

    <div class="text-center">
        <a href="{{ route('home') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900 hover:underline">
            &larr; Kembali ke Beranda
        </a>
    </div>
</div>
@endsection
