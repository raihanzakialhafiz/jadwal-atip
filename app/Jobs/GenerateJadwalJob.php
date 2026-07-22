<?php

namespace App\Jobs;

use App\Models\VersiJadwal;
use App\Services\PenjadwalanService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GenerateJadwalJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 300;
    public int $tries   = 1;

    public function __construct(private int $versiJadwalId) {}

    public function handle(PenjadwalanService $service): void
    {
        $versi = VersiJadwal::findOrFail($this->versiJadwalId);

        $versi->update(['catatan' => 'Sedang diproses oleh engine penjadwalan…']);

        try {
            $hasil = $service->generate($this->versiJadwalId);

            Log::info('GenerateJadwalJob selesai', [
                'versi_jadwal_id' => $this->versiJadwalId,
                'placed'          => $hasil['placed'],
                'failed'          => $hasil['failed'],
            ]);
        } catch (\Throwable $e) {
            $versi->update([
                'catatan' => 'Generate gagal: ' . $e->getMessage(),
            ]);

            Log::error('GenerateJadwalJob error', [
                'versi_jadwal_id' => $this->versiJadwalId,
                'error'           => $e->getMessage(),
                'trace'           => $e->getTraceAsString(),
            ]);

            throw $e;
        }
    }
}
