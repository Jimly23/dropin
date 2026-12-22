@extends('layouts.app')

@section('title', 'DropIn — Kirim & Ambil Teks atau File Sementara')

@section('content')
<div class="space-y-6">
    <div class="text-center sm:text-left">
        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">
            Pindah teks &amp; file antar-perangkat dalam hitungan detik
        </h1>
        <p class="mt-1.5 text-sm sm:text-base text-slate-600">
            Tanpa akun, tanpa riwayat permanen. Dapatkan kode 4 karakter atau QR code sekali pakai.
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Card Ambil (Mobile-first: tampil paling atas di HP agar cepat input kode) --}}
        <section class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6">
            <div class="flex items-center gap-2.5 mb-4">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">Ambil Transfer</h2>
                    <p class="text-xs text-slate-500">Masukkan 4 karakter kode akses</p>
                </div>
            </div>

            <form method="POST" action="{{ route('transfers.lookup') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="lookup-code" class="sr-only">Kode 4 Karakter</label>
                    <input
                        id="lookup-code"
                        name="code"
                        type="text"
                        maxlength="4"
                        minlength="4"
                        required
                        autocomplete="off"
                        autocapitalize="characters"
                        spellcheck="false"
                        inputmode="text"
                        value="{{ old('code') }}"
                        placeholder="A7K9"
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 px-4 py-3.5 text-center font-mono text-3xl font-bold tracking-[0.45em] uppercase text-slate-900 placeholder:text-slate-300 focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    >
                    @error('code')
                        <p class="mt-2 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <button
                    type="submit"
                    class="w-full min-h-[48px] inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white hover:bg-slate-800 active:scale-[0.99] transition cursor-pointer"
                >
                    <span>Buka / Ambil</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                    </svg>
                </button>
            </form>

            <div class="mt-4 rounded-xl bg-slate-50 border border-slate-200/70 p-3 text-xs text-slate-600 leading-relaxed">
                Kode hanya menggunakan huruf <span class="font-mono font-semibold text-slate-800">A-Z</span> (tanpa O/I) dan angka <span class="font-mono font-semibold text-slate-800">2-9</span> agar mudah dibaca antar-layar.
            </div>
        </section>

        {{-- Card Kirim --}}
        <section class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-6">
            <div class="flex items-center justify-between gap-3 mb-5">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">Kirim Baru</h2>
                        <p class="text-xs text-slate-500">Teks hingga 50.000 karakter atau File maks 20 MB</p>
                    </div>
                </div>
            </div>

            @php
                $initialType = old('type', $errors->has('file') ? 'file' : 'text');
                $initialExpiry = (string) old('expires_in', '60');
            @endphp

            <div id="send-error-box" class="mb-4 hidden rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-sm text-rose-700"></div>

            @if ($errors->any() && !$errors->has('code'))
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-sm text-rose-700">
                    <ul class="list-disc pl-4 space-y-1">
                        @foreach ($errors->all() as $error)
                            @if ($error !== $errors->first('code'))
                                <li>{{ $error }}</li>
                            @endif
                        @endforeach
                    </ul>
                </div>
            @endif

            <form
                id="send-form"
                method="POST"
                action="{{ route('transfers.store') }}"
                enctype="multipart/form-data"
                class="space-y-5"
            >
                @csrf
                <input type="hidden" name="type" id="transfer-type" value="{{ $initialType }}">

                {{-- Tab Mode --}}
                <div class="grid grid-cols-2 gap-2 rounded-xl bg-slate-100 p-1">
                    <button
                        type="button"
                        data-mode-btn="text"
                        class="min-h-[44px] rounded-lg px-4 py-2 text-sm font-semibold transition cursor-pointer {{ $initialType === 'text' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}"
                    >
                        Mode Teks
                    </button>
                    <button
                        type="button"
                        data-mode-btn="file"
                        class="min-h-[44px] rounded-lg px-4 py-2 text-sm font-semibold transition cursor-pointer {{ $initialType === 'file' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}"
                    >
                        Mode File
                    </button>
                </div>

                {{-- Panel Teks --}}
                <div id="panel-text" class="{{ $initialType === 'text' ? '' : 'hidden' }} space-y-2">
                    <div class="flex items-center justify-between">
                        <label for="text-content" class="text-sm font-medium text-slate-700">Isi Teks</label>
                        <span id="char-counter" class="text-xs text-slate-500 font-mono">0 / 50.000</span>
                    </div>
                    <textarea
                        id="text-content"
                        name="text_content"
                        rows="6"
                        maxlength="50000"
                        placeholder="Tempel catatan, token, perintah terminal, atau link di sini..."
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    >{{ old('text_content') }}</textarea>
                </div>

                {{-- Panel File --}}
                <div id="panel-file" class="{{ $initialType === 'file' ? '' : 'hidden' }} space-y-2">
                    <label for="file-input" class="text-sm font-medium text-slate-700 block">Pilih File (Maks 20 MB)</label>
                    <label
                        id="drop-zone"
                        for="file-input"
                        class="flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 bg-slate-50/70 px-4 py-7 text-center hover:border-indigo-400 hover:bg-indigo-50/40 transition cursor-pointer"
                    >
                        <svg class="w-9 h-9 text-slate-400 mb-2" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                        </svg>
                        <span class="text-sm font-medium text-slate-700">Ketuk untuk pilih atau seret file ke sini</span>
                        <span id="selected-file-info" class="mt-1 text-xs text-slate-500">Belum ada file dipilih (maks 20 MB)</span>
                        <input id="file-input" name="file" type="file" class="sr-only">
                    </label>
                </div>

                {{-- Masa Berlaku --}}
                <div class="space-y-2">
                    <span class="block text-sm font-medium text-slate-700">Masa Berlaku</span>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach ([15 => '15 Menit', 60 => '1 Jam', 360 => '6 Jam', 1440 => '24 Jam'] as $minutes => $label)
                            <label class="cursor-pointer">
                                <input
                                    type="radio"
                                    name="expires_in"
                                    value="{{ $minutes }}"
                                    class="peer sr-only"
                                    {{ $initialExpiry === (string) $minutes ? 'checked' : '' }}
                                >
                                <span class="flex min-h-[42px] items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs sm:text-sm font-medium text-slate-700 peer-checked:border-indigo-600 peer-checked:bg-indigo-50 peer-checked:text-indigo-700 transition">
                                    {{ $label }}
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Opsi Keamanan --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                    <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-3.5 cursor-pointer hover:bg-slate-50 transition">
                        <input
                            type="checkbox"
                            name="burn_after_read"
                            value="1"
                            {{ old('burn_after_read') ? 'checked' : '' }}
                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                        >
                        <span>
                            <span class="block text-sm font-medium text-slate-800">Burn after reading</span>
                            <span class="block text-xs text-slate-500">Hapus otomatis setelah 1x dibuka/diunduh</span>
                        </span>
                    </label>

                    <div class="rounded-xl border border-slate-200 p-3.5">
                        <label for="max-downloads" class="block text-sm font-medium text-slate-800 mb-1">
                            Max downloads <span class="text-xs font-normal text-slate-500">(opsional)</span>
                        </label>
                        <input
                            id="max-downloads"
                            name="max_downloads"
                            type="number"
                            min="1"
                            max="100"
                            value="{{ old('max_downloads') }}"
                            placeholder="Tak terbatas"
                            class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        >
                    </div>
                </div>

                {{-- Progress Bar Upload --}}
                <div id="upload-progress-wrap" class="hidden space-y-1.5 rounded-xl bg-indigo-50/70 border border-indigo-200/80 p-3.5">
                    <div class="flex items-center justify-between text-xs font-medium text-indigo-800">
                        <span id="upload-progress-label">Mengunggah...</span>
                        <span id="upload-progress-pct" class="font-mono">0%</span>
                    </div>
                    <div class="h-2.5 w-full overflow-hidden rounded-full bg-indigo-100">
                        <div id="upload-progress-bar" class="h-full w-0 rounded-full bg-indigo-600 transition-all duration-150"></div>
                    </div>
                </div>

                <button
                    id="submit-btn"
                    type="submit"
                    class="w-full min-h-[48px] inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 disabled:opacity-60 disabled:cursor-not-allowed active:scale-[0.99] transition cursor-pointer"
                >
                    <span>Kirim &amp; Buat Kode Akses</span>
                </button>
            </form>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const lookupInput = document.getElementById('lookup-code');
    if (lookupInput) {
        lookupInput.addEventListener('input', function () {
            this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 4);
        });
    }

    const typeInput = document.getElementById('transfer-type');
    const modeButtons = document.querySelectorAll('[data-mode-btn]');
    const panelText = document.getElementById('panel-text');
    const panelFile = document.getElementById('panel-file');
    const textArea = document.getElementById('text-content');
    const charCounter = document.getElementById('char-counter');
    const fileInput = document.getElementById('file-input');
    const dropZone = document.getElementById('drop-zone');
    const selectedFileInfo = document.getElementById('selected-file-info');
    const sendForm = document.getElementById('send-form');
    const submitBtn = document.getElementById('submit-btn');
    const errorBox = document.getElementById('send-error-box');
    const progressWrap = document.getElementById('upload-progress-wrap');
    const progressBar = document.getElementById('upload-progress-bar');
    const progressPct = document.getElementById('upload-progress-pct');
    const progressLabel = document.getElementById('upload-progress-label');

    const MAX_FILE_BYTES = 20 * 1024 * 1024;

    function setMode(mode) {
        typeInput.value = mode;
        panelText.classList.toggle('hidden', mode !== 'text');
        panelFile.classList.toggle('hidden', mode !== 'file');
        modeButtons.forEach((btn) => {
            const active = btn.getAttribute('data-mode-btn') === mode;
            btn.classList.toggle('bg-white', active);
            btn.classList.toggle('text-indigo-700', active);
            btn.classList.toggle('shadow-sm', active);
            btn.classList.toggle('text-slate-600', !active);
        });
    }

    modeButtons.forEach((btn) => {
        btn.addEventListener('click', () => setMode(btn.getAttribute('data-mode-btn')));
    });

    function updateCounter() {
        if (!textArea || !charCounter) return;
        charCounter.textContent = textArea.value.length.toLocaleString('id-ID') + ' / 50.000';
    }
    if (textArea) {
        textArea.addEventListener('input', updateCounter);
        updateCounter();
    }

    function formatSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    function showSelectedFile(file) {
        if (!file) {
            selectedFileInfo.textContent = 'Belum ada file dipilih (maks 20 MB)';
            selectedFileInfo.classList.remove('text-rose-600', 'font-medium');
            return;
        }
        if (file.size > MAX_FILE_BYTES) {
            selectedFileInfo.textContent = file.name + ' (' + formatSize(file.size) + ') — Melebihi batas 20 MB!';
            selectedFileInfo.classList.add('text-rose-600', 'font-medium');
            return;
        }
        selectedFileInfo.textContent = file.name + ' (' + formatSize(file.size) + ')';
        selectedFileInfo.classList.remove('text-rose-600', 'font-medium');
    }

    if (fileInput) {
        fileInput.addEventListener('change', function () {
            showSelectedFile(this.files[0]);
        });
    }

    if (dropZone && fileInput) {
        ['dragenter', 'dragover'].forEach((evt) => {
            dropZone.addEventListener(evt, (e) => {
                e.preventDefault();
                dropZone.classList.add('border-indigo-500', 'bg-indigo-50/70');
            });
        });
        ['dragleave', 'drop'].forEach((evt) => {
            dropZone.addEventListener(evt, (e) => {
                e.preventDefault();
                dropZone.classList.remove('border-indigo-500', 'bg-indigo-50/70');
            });
        });
        dropZone.addEventListener('drop', (e) => {
            if (e.dataTransfer && e.dataTransfer.files.length > 0) {
                fileInput.files = e.dataTransfer.files;
                showSelectedFile(fileInput.files[0]);
                setMode('file');
            }
        });
    }

    function showError(messages) {
        const items = Array.isArray(messages) ? messages : [messages];
        errorBox.innerHTML = '';
        const ul = document.createElement('ul');
        ul.className = 'list-disc pl-4 space-y-1';
        items.forEach((msg) => {
            const li = document.createElement('li');
            li.textContent = msg;
            ul.appendChild(li);
        });
        errorBox.appendChild(ul);
        errorBox.classList.remove('hidden');
        errorBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    if (sendForm) {
        sendForm.addEventListener('submit', function (e) {
            e.preventDefault();
            errorBox.classList.add('hidden');

            if (typeInput.value === 'file') {
                const file = fileInput.files && fileInput.files[0];
                if (!file) {
                    showError('Pilih file terlebih dahulu saat mode File dipilih.');
                    return;
                }
                if (file.size > MAX_FILE_BYTES) {
                    showError('Ukuran file melebihi batas maksimal 20 MB.');
                    return;
                }
            } else if (!textArea.value.trim()) {
                showError('Teks tidak boleh kosong saat mode Teks dipilih.');
                return;
            }

            const formData = new FormData(sendForm);
            const xhr = new XMLHttpRequest();
            xhr.open('POST', sendForm.action, true);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

            submitBtn.disabled = true;
            progressWrap.classList.remove('hidden');
            progressBar.style.width = '0%';
            progressPct.textContent = '0%';
            progressLabel.textContent = typeInput.value === 'file' ? 'Mengunggah file...' : 'Menyimpan teks...';

            xhr.upload.addEventListener('progress', function (evt) {
                if (evt.lengthComputable) {
                    const pct = Math.min(100, Math.round((evt.loaded / evt.total) * 100));
                    progressBar.style.width = pct + '%';
                    progressPct.textContent = pct + '%';
                    if (pct === 100) {
                        progressLabel.textContent = 'Memproses di server...';
                    }
                }
            });

            xhr.addEventListener('load', function () {
                submitBtn.disabled = false;

                if (xhr.status >= 200 && xhr.status < 300) {
                    try {
                        const data = JSON.parse(xhr.responseText);
                        if (data.redirect_url) {
                            window.location.href = data.redirect_url;
                            return;
                        }
                    } catch (_) {}
                }

                progressWrap.classList.add('hidden');

                if (xhr.status === 422) {
                    try {
                        const err = JSON.parse(xhr.responseText);
                        const list = err.errors ? Object.values(err.errors).flat() : [err.message || 'Validasi gagal.'];
                        showError(list);
                        return;
                    } catch (_) {}
                }

                if (xhr.status === 429) {
                    showError('Terlalu banyak permintaan pengiriman. Tunggu sebentar lalu coba lagi.');
                    return;
                }

                if (xhr.status === 413) {
                    showError('Ukuran file melebihi batas maksimal server (20 MB).');
                    return;
                }

                showError('Terjadi kesalahan saat mengirim data. Silakan muat ulang halaman dan coba lagi.');
            });

            xhr.addEventListener('error', function () {
                submitBtn.disabled = false;
                progressWrap.classList.add('hidden');
                showError('Koneksi jaringan terputus saat mengunggah.');
            });

            xhr.send(formData);
        });
    }
});
</script>
@endpush
