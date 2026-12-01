<?php

namespace App\Http\Controllers;

use App\Models\BellHistory;
use App\Models\BellSchedule;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $settings = Setting::current();
        $now = now($settings->timezone);
        $activeSchedules = BellSchedule::query()
            ->where('is_active', true)
            ->orderBy('time')
            ->get();
        $soundFiles = Storage::disk('local')->files('bells');

        $nextSchedule = $activeSchedules
            ->flatMap(function (BellSchedule $schedule) use ($now) {
                return collect($schedule->days)->map(function (int $day) use ($now, $schedule) {
                    $daysAhead = ($day - $now->dayOfWeekIso + 7) % 7;
                    $occursAt = $now->copy()
                        ->addDays($daysAhead)
                        ->setTimeFromTimeString($schedule->time);

                    if ($occursAt->lessThanOrEqualTo($now)) {
                        $occursAt->addWeek();
                    }

                    return [
                        'schedule' => $schedule,
                        'occurs_at' => $occursAt,
                    ];
                });
            })
            ->sortBy(fn (array $occurrence): int => $occurrence['occurs_at']->getTimestamp())
            ->first();

        return view('dashboard', [
            'settings' => $settings,
            'now' => $now,
            'todayScheduleCount' => $activeSchedules
                ->filter(fn (BellSchedule $schedule): bool => in_array($now->dayOfWeekIso, $schedule->days, true))
                ->count(),
            'nextSchedule' => $nextSchedule,
            'autoBellSchedules' => $activeSchedules->map(fn (BellSchedule $schedule): array => [
                'id' => $schedule->id,
                'name' => $schedule->name,
                'time' => substr($schedule->time, 0, 5),
                'days' => array_map('intval', $schedule->days ?? []),
                'sound' => $schedule->sound ?: $settings->selected_sound,
            ])->values(),
            'manualDefaultSound' => in_array($settings->selected_sound, $soundFiles, true)
                ? $settings->selected_sound
                : ($soundFiles[0] ?? null),
            'histories' => BellHistory::query()
                ->with(['schedule', 'user'])
                ->latest()
                ->paginate(10),
            'soundFiles' => $soundFiles,
        ]);
    }
}
