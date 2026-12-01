<?php

namespace App\Services;

use App\Models\BellHistory;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Throwable;

class BellAudioService
{
    public function play(BellHistory $history): BellHistory
    {
        $settings = Setting::current();
        $sound = $history->sound;

        if (! $sound || ! Storage::disk('local')->exists($sound)) {
            return $this->fail($history, 'File suara belum tersedia. Unggah atau pilih suara terlebih dahulu.');
        }

        $player = config('services.sibesma.audio_player');

        if (blank($player)) {
            return $this->fail($history, 'Layanan audio belum dikonfigurasi pada server.');
        }

        $lock = Cache::lock('sibesma:audio-playback', 3600);

        if (! $lock->get()) {
            return $this->fail($history, 'Audio sedang diputar. Coba lagi setelah pemutaran selesai.');
        }

        $history->update(['sound' => $sound]);

        try {
            $process = Process::forever();

            if (PHP_OS_FAMILY === 'Windows') {
                $process->env(['SDL_AUDIODRIVER' => 'directsound']);
            }

            $result = $process->run([
                $player,
                '-nodisp',
                '-autoexit',
                '-loglevel',
                'error',
                '-vn',
                '-volume',
                (string) $settings->volume,
                Storage::disk('local')->path($sound),
            ]);

            if ($result->failed()) {
                $message = 'Pemutaran audio gagal. Periksa layanan audio dan perangkat speaker server.';
                Log::warning('SIBESMA audio player returned a failure.', [
                    'history_id' => $history->id,
                    'exit_code' => $result->exitCode(),
                    'error' => $result->errorOutput(),
                ]);

                return $this->fail($history, $message);
            }

            $history->update([
                'status' => 'success',
                'message' => 'Bel berhasil diputar.',
            ]);

            return $history->refresh();
        } catch (Throwable $exception) {
            Log::error('SIBESMA could not run the audio player.', [
                'history_id' => $history->id,
                'exception' => $exception->getMessage(),
            ]);

            return $this->fail($history, 'Pemutaran audio gagal. Periksa konfigurasi layanan audio server.');
        } finally {
            $lock->release();
        }
    }

    private function fail(BellHistory $history, string $message): BellHistory
    {
        $history->update([
            'status' => 'failed',
            'message' => $message,
        ]);

        return $history->refresh();
    }
}
