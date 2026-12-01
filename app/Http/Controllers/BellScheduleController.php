<?php

namespace App\Http\Controllers;

use App\Models\BellHistory;
use App\Models\BellSchedule;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BellScheduleController extends Controller
{
    private const array DAY_NAMES = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    public function index(): View
    {
        return view('schedules.index', [
            'schedules' => BellSchedule::query()->orderBy('time')->get(),
            'dayNames' => self::DAY_NAMES,
            'defaultSound' => Setting::current()->selected_sound,
        ]);
    }

    public function create(): View
    {
        return view('schedules.create', [
            'schedule' => new BellSchedule(['is_active' => true]),
            'dayNames' => self::DAY_NAMES,
            'soundFiles' => Storage::disk('local')->files('bells'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        BellSchedule::query()->create($this->validatedSchedule($request));

        return redirect()->route('schedules.index')->with('success', 'Jadwal bel berhasil ditambahkan.');
    }

    public function edit(BellSchedule $schedule): View
    {
        return view('schedules.edit', [
            'schedule' => $schedule,
            'dayNames' => self::DAY_NAMES,
            'soundFiles' => Storage::disk('local')->files('bells'),
        ]);
    }

    public function update(Request $request, BellSchedule $schedule): RedirectResponse
    {
        $schedule->update($this->validatedSchedule($request));

        return redirect()->route('schedules.index')->with('success', 'Jadwal bel berhasil diperbarui.');
    }

    public function destroy(BellSchedule $schedule): RedirectResponse
    {
        $schedule->delete();

        return redirect()->route('schedules.index')->with('success', 'Jadwal bel berhasil dihapus.');
    }

    public function recordBrowserPlayback(Request $request, BellSchedule $schedule): JsonResponse
    {
        abort_unless($schedule->is_active, 404);

        $data = $request->validate([
            'scheduled_for' => ['required', 'date_format:Y-m-d H:i:s'],
            'status' => ['required', Rule::in(['success', 'failed'])],
        ]);
        $settings = Setting::current();
        $scheduledFor = Carbon::createFromFormat('Y-m-d H:i:s', $data['scheduled_for'], $settings->timezone);

        if (
            $scheduledFor->format('H:i') !== substr($schedule->time, 0, 5)
            || $scheduledFor->format('s') !== '00'
            || ! in_array($scheduledFor->dayOfWeekIso, $schedule->days, true)
        ) {
            throw ValidationException::withMessages([
                'scheduled_for' => 'Waktu pemutaran tidak sesuai jadwal.',
            ]);
        }

        $storage = Storage::disk('local');
        $sound = $schedule->sound ?: $settings->selected_sound;
        $soundAvailable = is_string($sound)
            && in_array($sound, $storage->files('bells'), true)
            && $storage->exists($sound);
        $status = $data['status'] === 'success' && $soundAvailable ? 'success' : 'failed';
        $message = match (true) {
            ! $soundAvailable => 'File suara jadwal belum tersedia. Pilih suara pada jadwal tersebut.',
            $status === 'success' => 'Alarm otomatis berhasil diputar melalui browser.',
            default => 'Browser tidak dapat memutar alarm otomatis. Periksa perangkat audio.',
        };

        $history = BellHistory::query()->firstOrCreate(
            [
                'bell_schedule_id' => $schedule->id,
                'scheduled_for' => $scheduledFor,
            ],
            [
                'user_id' => $request->user()->id,
                'operation' => 'automatic',
                'sound' => $sound,
                'status' => 'pending',
            ],
        );

        if ($history->wasRecentlyCreated || $history->status !== 'success') {
            $history->update([
                'user_id' => $request->user()->id,
                'sound' => $sound,
                'status' => $status,
                'message' => $message,
            ]);
        }

        return response()->json([
            'status' => $history->status,
            'message' => $history->message,
        ]);
    }

    /**
     * @return array{name: string, time: string, days: array<int>, sound: string, is_active: bool}
     */
    private function validatedSchedule(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'time' => ['required', 'date_format:H:i'],
            'days' => ['required', 'array', 'min:1'],
            'days.*' => ['required', 'integer', Rule::in(array_keys(self::DAY_NAMES)), 'distinct'],
            'sound' => ['required', 'string', 'max:255', Rule::in(Storage::disk('local')->files('bells'))],
            'is_active' => ['required', 'boolean'],
        ]);

        $data['days'] = array_map('intval', $data['days']);

        return $data;
    }
}
