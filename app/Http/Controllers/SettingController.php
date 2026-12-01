<?php

namespace App\Http\Controllers;

use App\Models\BellSchedule;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        return view('settings.index', [
            'settings' => Setting::current(),
            'soundFiles' => Storage::disk('local')->files('bells'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'automatic_enabled' => ['required', 'boolean'],
            'volume' => ['required', 'integer', 'between:0,100'],
            'timezone' => ['required', 'string', Rule::in(timezone_identifiers_list())],
        ]);

        Setting::current()->update($data);

        return back()->with('success', 'Pengaturan berhasil disimpan.');
    }

    public function storeSound(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sound' => [
                'required',
                'file',
                'mimetypes:audio/mpeg,audio/mp3,audio/ogg,application/ogg,audio/wav,audio/x-wav,audio/mp4,video/mp4,application/mp4',
                'extensions:mp3,mpeg,mpga,wav,ogg,oga,m4a,mp4',
                'max:10240',
            ],
        ]);

        $extension = match ($data['sound']->getMimeType()) {
            'audio/mpeg', 'audio/mp3' => 'mp3',
            'audio/ogg', 'application/ogg' => 'ogg',
            'audio/wav', 'audio/x-wav' => 'wav',
            'audio/mp4' => 'm4a',
            'video/mp4', 'application/mp4' => 'mp4',
            default => throw new \LogicException('Validated audio file has an unsupported MIME type.'),
        };
        $filename = Str::slug(pathinfo($data['sound']->getClientOriginalName(), PATHINFO_FILENAME))
            .'-'.Str::random(8)
            .'.'.$extension;
        $path = $data['sound']->storeAs('bells', $filename, 'local');

        if (! is_string($path)) {
            return back()->withErrors(['sound' => 'File suara tidak dapat disimpan. Periksa ruang penyimpanan server.']);
        }

        $settings = Setting::current();

        if ($settings->selected_sound === null) {
            $settings->update(['selected_sound' => $path]);
        }

        return back()->with('success', 'File suara berhasil diunggah.');
    }

    public function destroySound(string $sound): RedirectResponse
    {
        $sound = 'bells/'.$sound;
        $storage = Storage::disk('local');
        abort_unless($storage->exists($sound), 404);

        if (BellSchedule::query()->where('sound', $sound)->exists()) {
            return back()->with('error', 'File ini masih digunakan oleh jadwal bel.');
        }

        $storage->delete($sound);

        $settings = Setting::current();

        if ($settings->selected_sound === $sound) {
            $settings->update(['selected_sound' => null]);
        }

        return back()->with('success', 'File suara berhasil dihapus.');
    }
}
