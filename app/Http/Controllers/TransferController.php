<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransferRequest;
use App\Models\Transfer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TransferController extends Controller
{
    public function home(): View
    {
        return view('home');
    }

    public function store(StoreTransferRequest $request): View|JsonResponse
    {
        $validated = $request->validated();
        $type = $validated['type'];
        $expiresAt = now()->addMinutes((int) $validated['expires_in']);
        $burnAfterRead = $request->boolean('burn_after_read');
        $maxDownloads = isset($validated['max_downloads']) && $validated['max_downloads'] !== ''
            ? (int) $validated['max_downloads']
            : null;

        $filePath = null;
        $originalName = null;
        $mimeType = null;
        $fileSize = 0;
        $textContent = null;

        if ($type === 'text') {
            $textContent = (string) $validated['text_content'];
        } else {
            $uploadedFile = $request->file('file');
            $originalName = $uploadedFile->getClientOriginalName();
            $mimeType = $uploadedFile->getMimeType() ?: $uploadedFile->getClientMimeType() ?: 'application/octet-stream';
            $fileSize = (int) $uploadedFile->getSize();
            $filePath = $uploadedFile->store('transfers', 'local');
        }

        try {
            $transfer = DB::transaction(function () use (
                $type,
                $textContent,
                $filePath,
                $originalName,
                $mimeType,
                $fileSize,
                $burnAfterRead,
                $maxDownloads,
                $expiresAt
            ): Transfer {
                return Transfer::create([
                    'code' => Transfer::generateUniqueCode(),
                    'type' => $type,
                    'text_content' => $textContent,
                    'file_path' => $filePath,
                    'original_name' => $originalName,
                    'mime_type' => $mimeType,
                    'file_size' => $fileSize,
                    'burn_after_read' => $burnAfterRead,
                    'max_downloads' => $maxDownloads,
                    'download_count' => 0,
                    'expires_at' => $expiresAt,
                ]);
            });
        } catch (\Throwable $e) {
            if ($filePath) {
                Storage::disk('local')->delete($filePath);
            }
            throw $e;
        }

        if ($request->expectsJson()) {
            $signedUrl = URL::temporarySignedRoute(
                'transfers.created',
                now()->addMinutes(10),
                ['code' => $transfer->code]
            );

            return response()->json([
                'code' => $transfer->code,
                'redirect_url' => $signedUrl,
            ]);
        }

        return $this->renderCreatedView($transfer);
    }

    public function created(string $code): View|Response
    {
        $normalized = $this->normalizeAndValidateCode($code);
        $transfer = Transfer::where('code', $normalized)->firstOrFail();

        if ($transfer->isExpired()) {
            return response()->view('errors.410', ['reason' => 'expired'], 410);
        }

        return $this->renderCreatedView($transfer);
    }

    public function lookup(Request $request): RedirectResponse
    {
        $normalized = strtoupper(preg_replace('/\s+/', '', (string) $request->input('code', '')));
        $request->merge(['code' => $normalized]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'size:4', 'regex:/^[A-HJ-NP-Z2-9]{4}$/'],
        ], [
            'code.required' => 'Masukkan kode 4 karakter terlebih dahulu.',
            'code.size' => 'Kode harus terdiri dari tepat 4 karakter.',
            'code.regex' => 'Format kode tidak valid (hanya huruf A-Z tanpa O/I dan angka 2-9).',
        ]);

        return redirect()->route('transfers.show', ['code' => $validated['code']]);
    }

    public function show(string $code): View|Response
    {
        $normalized = $this->normalizeAndValidateCode($code);

        $result = DB::transaction(function () use ($normalized): array {
            $transfer = Transfer::where('code', $normalized)->lockForUpdate()->first();

            if ($transfer === null) {
                return ['status' => 404];
            }

            if ($transfer->isExpired()) {
                return ['status' => 410, 'reason' => 'expired'];
            }

            if ($transfer->isExhausted()) {
                return ['status' => 410, 'reason' => 'exhausted'];
            }

            if ($transfer->type === 'file') {
                if (! $transfer->file_path || ! Storage::disk('local')->exists($transfer->file_path)) {
                    $transfer->delete();

                    return ['status' => 404];
                }

                return [
                    'status' => 200,
                    'type' => 'file',
                    'data' => [
                        'code' => $transfer->code,
                        'originalName' => $transfer->safeOriginalName(),
                        'formattedSize' => $transfer->formattedFileSize(),
                        'mimeType' => $transfer->mime_type ?: 'application/octet-stream',
                        'burnAfterRead' => $transfer->burn_after_read,
                        'maxDownloads' => $transfer->max_downloads,
                        'downloadCount' => $transfer->download_count,
                        'remainingDownloads' => $transfer->remainingDownloads(),
                        'expiresAt' => $transfer->expires_at,
                    ],
                ];
            }

            $transfer->download_count += 1;
            $transfer->save();

            $remaining = $transfer->remainingDownloads();
            $shouldDelete = $transfer->burn_after_read || $transfer->isExhausted();

            $payload = [
                'code' => $transfer->code,
                'textContent' => (string) $transfer->text_content,
                'burnAfterRead' => $transfer->burn_after_read,
                'maxDownloads' => $transfer->max_downloads,
                'downloadCount' => $transfer->download_count,
                'remainingDownloads' => $remaining,
                'expiresAt' => $transfer->expires_at,
                'wasDestroyed' => $shouldDelete,
            ];

            if ($shouldDelete) {
                $transfer->delete();
            }

            return [
                'status' => 200,
                'type' => 'text',
                'data' => $payload,
            ];
        });

        if ($result['status'] === 404) {
            abort(404);
        }

        if ($result['status'] === 410) {
            return response()->view('errors.410', ['reason' => $result['reason']], 410);
        }

        if ($result['type'] === 'file') {
            return view('show-file', $result['data']);
        }

        return view('show-text', $result['data']);
    }

    public function download(string $code): BinaryFileResponse|Response
    {
        $normalized = $this->normalizeAndValidateCode($code);

        $result = DB::transaction(function () use ($normalized): array {
            $transfer = Transfer::where('code', $normalized)->lockForUpdate()->first();

            if ($transfer === null || $transfer->type !== 'file') {
                return ['status' => 404];
            }

            if ($transfer->isExpired()) {
                return ['status' => 410, 'reason' => 'expired'];
            }

            if ($transfer->isExhausted()) {
                return ['status' => 410, 'reason' => 'exhausted'];
            }

            if (! $transfer->file_path || ! Storage::disk('local')->exists($transfer->file_path)) {
                $transfer->delete();

                return ['status' => 404];
            }

            $transfer->download_count += 1;
            $transfer->save();

            $shouldDelete = $transfer->burn_after_read || $transfer->isExhausted();
            $absolutePath = Storage::disk('local')->path($transfer->file_path);
            $downloadName = $transfer->safeOriginalName();
            $mimeType = $transfer->mime_type ?: 'application/octet-stream';

            if ($shouldDelete) {
                $transfer->delete();
            }

            return [
                'status' => 200,
                'path' => $absolutePath,
                'name' => $downloadName,
                'mime' => $mimeType,
                'deleteAfter' => $shouldDelete,
            ];
        });

        if ($result['status'] === 404) {
            abort(404);
        }

        if ($result['status'] === 410) {
            return response()->view('errors.410', ['reason' => $result['reason']], 410);
        }

        $response = response()->download($result['path'], $result['name'], [
            'Content-Type' => $result['mime'],
            'X-Content-Type-Options' => 'nosniff',
        ]);

        if ($result['deleteAfter']) {
            $response->deleteFileAfterSend(true);
        }

        return $response;
    }

    protected function renderCreatedView(Transfer $transfer): View
    {
        $shareUrl = route('transfers.show', ['code' => $transfer->code]);
        $qrSvg = (string) QrCode::format('svg')
            ->size(220)
            ->margin(1)
            ->generate($shareUrl);

        $qrSvg = preg_replace('/<\?xml.*?\?>\s*/s', '', $qrSvg) ?? $qrSvg;

        return view('created', [
            'transfer' => $transfer,
            'shareUrl' => $shareUrl,
            'qrSvg' => $qrSvg,
        ]);
    }

    protected function normalizeAndValidateCode(string $code): string
    {
        $normalized = strtoupper(trim($code));

        if (! preg_match('/^[A-HJ-NP-Z2-9]{4}$/', $normalized)) {
            abort(404);
        }

        return $normalized;
    }
}
