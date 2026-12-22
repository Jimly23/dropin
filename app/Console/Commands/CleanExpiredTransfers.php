<?php

namespace App\Console\Commands;

use App\Models\Transfer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanExpiredTransfers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'transfers:clean';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Hapus transfer yang sudah kedaluwarsa beserta file privat terkait';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $deletedCount = 0;

        Transfer::query()
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(200, function ($transfers) use (&$deletedCount): void {
                foreach ($transfers as $transfer) {
                    $transfer->deleteWithFile();
                    $deletedCount++;
                }
            });

        $orphanedFilesDeleted = $this->cleanOrphanedFiles();

        $this->info("Pembersihan selesai: {$deletedCount} transfer kedaluwarsa dan {$orphanedFilesDeleted} file yatim dihapus.");

        return self::SUCCESS;
    }

    protected function cleanOrphanedFiles(): int
    {
        $disk = Storage::disk('local');
        if (! $disk->exists('transfers')) {
            return 0;
        }

        $activePaths = Transfer::query()
            ->whereNotNull('file_path')
            ->pluck('file_path')
            ->flip();

        $cutoffTimestamp = now()->subMinutes(15)->getTimestamp();
        $deleted = 0;

        foreach ($disk->files('transfers') as $filePath) {
            if ($activePaths->has($filePath)) {
                continue;
            }

            if ($disk->lastModified($filePath) <= $cutoffTimestamp) {
                $disk->delete($filePath);
                $deleted++;
            }
        }

        return $deleted;
    }
}
