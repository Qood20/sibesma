<?php

namespace App\Http\Controllers;

use App\Models\BellHistory;
use App\Services\BellAudioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ManualBellController extends Controller
{
    public function store(Request $request, BellAudioService $audio): RedirectResponse
    {
        $soundFiles = Storage::disk('local')->files('bells');
        $data = $request->validate([
            'sound' => ['required', 'string', 'max:255', Rule::in($soundFiles)],
            'browser_status' => ['nullable', Rule::in(['success', 'failed'])],
        ]);
        $sound = $data['sound'];

        if (filled($data['browser_status'] ?? null)) {
            $soundAvailable = is_string($sound)
                && in_array($sound, $soundFiles, true)
                && Storage::disk('local')->exists($sound);
            $status = $data['browser_status'] === 'success' && $soundAvailable ? 'success' : 'failed';
            $message = match (true) {
                ! $soundAvailable => 'File suara belum tersedia. Unggah atau pilih suara terlebih dahulu.',
                $status === 'success' => 'Bel berhasil diputar melalui browser.',
                default => 'Browser tidak dapat memutar audio. Periksa perangkat audio dan format file.',
            };

            BellHistory::query()->create([
                'user_id' => $request->user()->id,
                'operation' => 'manual',
                'sound' => $sound,
                'status' => $status,
                'message' => $message,
            ]);

            return redirect()->route('dashboard')->with($status === 'success' ? 'success' : 'error', $message);
        }

        $history = BellHistory::query()->create([
            'user_id' => $request->user()->id,
            'operation' => 'manual',
            'sound' => $sound,
            'status' => 'pending',
        ]);
        $history = $audio->play($history);

        if ($history->status === 'success') {
            return redirect()->route('dashboard')->with('success', $history->message);
        }

        return redirect()->route('dashboard')->with('error', $history->message);
    }

    public function audio(Request $request): BinaryFileResponse
    {
        $storage = Storage::disk('local');
        $soundFiles = $storage->files('bells');
        $data = $request->validate([
            'sound' => ['required', 'string', 'max:255', Rule::in($soundFiles)],
        ]);
        $sound = $data['sound'];

        abort_unless(
            is_string($sound) && in_array($sound, $soundFiles, true) && $storage->exists($sound),
            404,
        );

        $mimeType = match (strtolower(pathinfo($sound, PATHINFO_EXTENSION))) {
            'mp4', 'm4a' => 'audio/mp4',
            'mp3', 'mpeg', 'mpga' => 'audio/mpeg',
            'ogg', 'oga' => 'audio/ogg',
            'wav' => 'audio/wav',
            default => 'application/octet-stream',
        };

        $response = response()->file($storage->path($sound), [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
        ]);

        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
