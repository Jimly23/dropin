<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Transfer extends Model
{
    /**
     * Unambiguous character set (excludes 0, O, 1, I).
     */
    public const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /**
     * Allowed expiry durations in minutes.
     */
    public const ALLOWED_EXPIRY_MINUTES = [15, 60, 360, 1440];

    /**
     * Maximum text payload length in characters.
     */
    public const MAX_TEXT_LENGTH = 50000;

    /**
     * Maximum file upload size in kilobytes (20 MB).
     */
    public const MAX_FILE_KB = 20480;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'type',
        'text_content',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
        'burn_after_read',
        'max_downloads',
        'download_count',
        'expires_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'burn_after_read' => 'boolean',
            'max_downloads' => 'integer',
            'download_count' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Generate a unique 4-character access code from the safe alphabet.
     */
    public static function generateUniqueCode(): string
    {
        $alphabet = self::CODE_ALPHABET;
        $maxIndex = strlen($alphabet) - 1;

        for ($attempt = 0; $attempt < 40; $attempt++) {
            $code = '';
            for ($i = 0; $i < 4; $i++) {
                $code .= $alphabet[random_int(0, $maxIndex)];
            }

            $existing = static::where('code', $code)->first();
            if ($existing === null) {
                return $code;
            }

            if ($existing->isExpired()) {
                $existing->deleteWithFile();

                return $code;
            }
        }

        throw new \RuntimeException('Gagal menghasilkan kode transfer unik.');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->lte(now());
    }

    public function isExhausted(): bool
    {
        if ($this->max_downloads === null) {
            return false;
        }

        return $this->download_count >= $this->max_downloads;
    }

    public function isUnavailable(): bool
    {
        return $this->isExpired() || $this->isExhausted();
    }

    public function remainingDownloads(): ?int
    {
        if ($this->max_downloads === null) {
            return null;
        }

        return max(0, $this->max_downloads - $this->download_count);
    }

    public function formattedFileSize(): string
    {
        $bytes = max(0, (int) $this->file_size);

        if ($bytes < 1024) {
            return $bytes.' B';
        }

        $units = ['KB', 'MB', 'GB'];
        $value = $bytes / 1024;

        foreach ($units as $unit) {
            if ($value < 1024 || $unit === 'GB') {
                return number_format($value, $value >= 100 ? 0 : 2).' '.$unit;
            }
            $value /= 1024;
        }

        return $bytes.' B';
    }

    public function safeOriginalName(): string
    {
        $name = (string) ($this->original_name ?? 'file');
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F"<>|:*?]/', '', $name) ?? '';
        $name = trim($name);

        return $name !== '' ? Str::limit($name, 180, '') : 'download';
    }

    /**
     * Delete the private file (if any) and the database record.
     */
    public function deleteWithFile(): void
    {
        if ($this->file_path) {
            Storage::disk('local')->delete($this->file_path);
        }

        $this->delete();
    }
}
