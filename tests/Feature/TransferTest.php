<?php

namespace Tests\Feature;

use App\Models\Transfer;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TransferTest extends TestCase
{
    use RefreshDatabase;

    public function test_send_text_creates_transfer_with_safe_code_qr_and_escaped_output(): void
    {
        $payload = '<script>alert("xss")</script> Halo dari Device A';

        $response = $this->post('/send', [
            'type' => 'text',
            'text_content' => $payload,
            'expires_in' => 60,
        ]);

        $response->assertOk();

        $transfer = Transfer::first();
        $this->assertNotNull($transfer);
        $this->assertSame('text', $transfer->type);
        $this->assertMatchesRegularExpression('/^[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{4}$/', $transfer->code);

        $response->assertSee($transfer->code);
        $response->assertSee('<svg', false);

        $showResponse = $this->get('/r/'.$transfer->code);
        $showResponse->assertOk();
        $showResponse->assertSee($payload);
        $showResponse->assertDontSee('<script>alert("xss")</script>', false);
    }

    public function test_send_via_json_returns_signed_redirect_url(): void
    {
        $response = $this->postJson('/send', [
            'type' => 'text',
            'text_content' => 'Teks via XHR progress bar',
            'expires_in' => 15,
        ]);

        $response->assertOk()
            ->assertJsonStructure(['code', 'redirect_url']);

        $createdPage = $this->get($response->json('redirect_url'));
        $createdPage->assertOk()
            ->assertSee($response->json('code'))
            ->assertSee('<svg', false);
    }

    public function test_send_file_stores_in_private_local_disk_and_downloads_safely(): void
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->create('laporan-rahasia.pdf', 512, 'application/pdf');

        $response = $this->post('/send', [
            'type' => 'file',
            'file' => $file,
            'expires_in' => 360,
            'max_downloads' => 3,
        ]);

        $response->assertOk();

        $transfer = Transfer::first();
        $this->assertNotNull($transfer);
        $this->assertSame('file', $transfer->type);
        $this->assertSame('laporan-rahasia.pdf', $transfer->original_name);
        $this->assertStringStartsWith('transfers/', (string) $transfer->file_path);
        Storage::disk('local')->assertExists($transfer->file_path);

        // Halaman konfirmasi tidak mengurangi kuota unduhan
        $preview = $this->get('/r/'.$transfer->code);
        $preview->assertOk()
            ->assertSee('laporan-rahasia.pdf')
            ->assertSee('3x dari 3x');

        $this->assertSame(0, $transfer->fresh()->download_count);

        // Unduhan pertama berhasil dan menambah download_count
        $download = $this->get('/r/'.$transfer->code.'/download');
        $download->assertOk();
        $download->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->assertSame(1, $transfer->fresh()->download_count);
        Storage::disk('local')->assertExists($transfer->file_path);
    }

    public function test_validation_rejects_oversized_text_and_oversized_file(): void
    {
        Storage::fake('local');

        $tooLongText = str_repeat('A', 50001);
        $this->post('/send', [
            'type' => 'text',
            'text_content' => $tooLongText,
            'expires_in' => 60,
        ])->assertSessionHasErrors('text_content');

        $oversizedFile = UploadedFile::fake()->create('besar.zip', 20481, 'application/zip');
        $this->post('/send', [
            'type' => 'file',
            'file' => $oversizedFile,
            'expires_in' => 60,
        ])->assertSessionHasErrors('file');

        $this->assertSame(0, Transfer::count());
    }

    public function test_lookup_normalizes_lowercase_code_and_returns_404_for_missing(): void
    {
        $transfer = Transfer::create([
            'code' => 'A7K9',
            'type' => 'text',
            'text_content' => 'Halo',
            'file_size' => 0,
            'burn_after_read' => false,
            'expires_at' => now()->addMinutes(30),
        ]);

        $this->post('/lookup', ['code' => 'a7k9'])
            ->assertRedirect('/r/'.$transfer->code);

        $this->get('/r/ZZZZ')->assertNotFound();
    }

    public function test_burn_after_read_deletes_text_after_first_read(): void
    {
        $transfer = Transfer::create([
            'code' => 'B3M8',
            'type' => 'text',
            'text_content' => 'Rahasia sekali baca',
            'file_size' => 0,
            'burn_after_read' => true,
            'expires_at' => now()->addHour(),
        ]);

        $this->get('/r/'.$transfer->code)
            ->assertOk()
            ->assertSee('Rahasia sekali baca')
            ->assertSee('otomatis dihapus');

        $this->assertDatabaseMissing('transfers', ['code' => 'B3M8']);
        $this->get('/r/B3M8')->assertNotFound();
    }

    public function test_burn_after_read_deletes_file_record_and_file_on_download(): void
    {
        Storage::fake('local');

        $storedPath = UploadedFile::fake()->create('sekali.txt', 10)->store('transfers', 'local');

        $transfer = Transfer::create([
            'code' => 'C4N7',
            'type' => 'file',
            'file_path' => $storedPath,
            'original_name' => 'sekali.txt',
            'mime_type' => 'text/plain',
            'file_size' => 10240,
            'burn_after_read' => true,
            'expires_at' => now()->addHour(),
        ]);

        // Preview tetap tersedia sebelum diunduh
        $this->get('/r/'.$transfer->code)
            ->assertOk()
            ->assertSee('Burn After Reading aktif');

        $this->assertDatabaseHas('transfers', ['code' => 'C4N7']);

        $download = $this->get('/r/'.$transfer->code.'/download');
        $download->assertOk();

        // Eksekusi pengiriman konten untuk memicu deleteFileAfterSend dari Symfony BinaryFileResponse
        ob_start();
        $download->baseResponse->sendContent();
        ob_end_clean();

        $this->assertDatabaseMissing('transfers', ['code' => 'C4N7']);
        Storage::disk('local')->assertMissing($storedPath);
    }

    public function test_expired_and_exhausted_transfers_return_410_gone(): void
    {
        Storage::fake('local');
        $expiredFile = UploadedFile::fake()->create('lama.txt', 10)->store('transfers', 'local');

        Transfer::create([
            'code' => 'D5P2',
            'type' => 'text',
            'text_content' => 'Sudah kedaluwarsa',
            'file_size' => 0,
            'burn_after_read' => false,
            'expires_at' => now()->subMinute(),
        ]);

        Transfer::create([
            'code' => 'E6Q3',
            'type' => 'file',
            'file_path' => $expiredFile,
            'original_name' => 'lama.txt',
            'mime_type' => 'text/plain',
            'file_size' => 10240,
            'burn_after_read' => false,
            'expires_at' => now()->subMinutes(5),
        ]);

        Transfer::create([
            'code' => 'F8R4',
            'type' => 'text',
            'text_content' => 'Kuota habis',
            'file_size' => 0,
            'burn_after_read' => false,
            'max_downloads' => 2,
            'download_count' => 2,
            'expires_at' => now()->addHour(),
        ]);

        $this->get('/r/D5P2')->assertStatus(410)->assertSee('Transfer Sudah Kedaluwarsa');
        $this->get('/r/E6Q3')->assertStatus(410);
        $this->get('/r/E6Q3/download')->assertStatus(410);
        $this->get('/r/F8R4')->assertStatus(410)->assertSee('Kuota Unduhan Habis');
    }

    public function test_clean_expired_transfers_command_deletes_expired_records_and_files(): void
    {
        Storage::fake('local');

        $expiredPath = UploadedFile::fake()->create('expired.bin', 20)->store('transfers', 'local');
        $activePath = UploadedFile::fake()->create('active.bin', 20)->store('transfers', 'local');

        Transfer::create([
            'code' => 'G2S5',
            'type' => 'file',
            'file_path' => $expiredPath,
            'original_name' => 'expired.bin',
            'mime_type' => 'application/octet-stream',
            'file_size' => 20480,
            'burn_after_read' => false,
            'expires_at' => now()->subMinutes(10),
        ]);

        Transfer::create([
            'code' => 'H3T6',
            'type' => 'text',
            'text_content' => 'Expired text',
            'file_size' => 0,
            'burn_after_read' => false,
            'expires_at' => now()->subSecond(),
        ]);

        Transfer::create([
            'code' => 'J4U7',
            'type' => 'file',
            'file_path' => $activePath,
            'original_name' => 'active.bin',
            'mime_type' => 'application/octet-stream',
            'file_size' => 20480,
            'burn_after_read' => false,
            'expires_at' => now()->addMinutes(30),
        ]);

        $this->artisan('transfers:clean')->assertExitCode(0);

        $this->assertDatabaseMissing('transfers', ['code' => 'G2S5']);
        $this->assertDatabaseMissing('transfers', ['code' => 'H3T6']);
        $this->assertDatabaseHas('transfers', ['code' => 'J4U7']);

        Storage::disk('local')->assertMissing($expiredPath);
        Storage::disk('local')->assertExists($activePath);
    }

    public function test_schedule_registers_transfers_clean_every_five_minutes(): void
    {
        $events = collect(app(Schedule::class)->events());

        $cleanEvent = $events->first(function ($event): bool {
            return str_contains((string) $event->command, 'transfers:clean');
        });

        $this->assertNotNull($cleanEvent);
        $this->assertSame('*/5 * * * *', $cleanEvent->expression);
    }
}
