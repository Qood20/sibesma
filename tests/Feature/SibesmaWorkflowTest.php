<?php

namespace Tests\Feature;

use App\Models\BellSchedule;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SibesmaWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_time_setup_creates_the_only_administrator_account(): void
    {
        $this->get(route('setup'))
            ->assertOk()
            ->assertSee('Daftarkan Admin');

        $this->post(route('setup.store'), [
            'name' => 'Admin Sekolah',
            'email' => 'admin@sibesma.test',
            'password' => 'strong-password',
            'password_confirmation' => 'strong-password',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('success', 'Akun Admin berhasil dibuat. Silakan masuk.');

        $admin = User::query()->where('role', 'admin')->sole();
        $this->assertSame('admin@sibesma.test', $admin->email);
        $this->assertTrue(Hash::check('strong-password', $admin->password));

        $this->get(route('setup'))->assertRedirect(route('login'));
        $this->post(route('setup.store'), [
            'name' => 'Another Admin',
            'email' => 'second-admin@sibesma.test',
            'password' => 'another-password',
            'password_confirmation' => 'another-password',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Akun Admin sudah terdaftar. Silakan masuk.');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_operator_can_sign_in_but_cannot_manage_admin_settings(): void
    {
        $operator = User::factory()->create();

        $this->post(route('login.store'), [
            'email' => $operator->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Bel manual')
            ->assertSee('Riwayat bel');
        $this->get(route('settings.index'))->assertForbidden();
        $this->get(route('schedules.index'))->assertOk();
    }

    public function test_administrator_can_create_an_operator_without_granting_admin_privileges(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('operators.store'), [
                'name' => 'Petugas Sekolah',
                'email' => 'operator@sibesma.test',
                'password' => 'strong-password',
                'password_confirmation' => 'strong-password',
                'role' => 'admin',
            ])
            ->assertRedirect(route('operators.index'));

        $operator = User::query()->where('email', 'operator@sibesma.test')->sole();
        $this->assertSame('operator', $operator->role);
        $this->assertTrue(Hash::check('strong-password', $operator->password));
    }

    public function test_only_an_administrator_can_create_a_bell_schedule(): void
    {
        Storage::fake('local');
        $sound = 'bells/morning-bell.mp3';
        Storage::disk('local')->put($sound, 'audio');
        $operator = User::factory()->create();

        $this->actingAs($operator)
            ->post(route('schedules.store'), [
                'name' => 'Bel masuk',
                'time' => '07:00',
                'days' => ['1', '2', '3', '4', '5'],
                'is_active' => '1',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('bell_schedules', 0);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('schedules.store'), [
                'name' => 'Bel masuk',
                'time' => '07:00',
                'days' => ['1', '2', '3', '4', '5'],
                'sound' => $sound,
                'is_active' => '1',
            ])
            ->assertRedirect(route('schedules.index'));

        $this->assertSame([1, 2, 3, 4, 5], BellSchedule::query()->sole()->days);
    }

    public function test_schedule_creation_requires_a_selected_sound_file(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('bells/morning-bell.mp3', 'audio');

        $this->from(route('schedules.create'))
            ->actingAs(User::factory()->admin()->create())
            ->post(route('schedules.store'), [
                'name' => 'Bel masuk',
                'time' => '07:00',
                'days' => ['1', '2', '3', '4', '5'],
                'is_active' => '1',
            ])
            ->assertRedirect(route('schedules.create'))
            ->assertSessionHasErrors('sound');

        $this->assertDatabaseCount('bell_schedules', 0);
    }

    public function test_manual_bell_requires_a_selected_sound_when_audio_is_not_configured(): void
    {
        Storage::fake('local');

        $this->from(route('dashboard'))
            ->actingAs(User::factory()->create())
            ->post(route('manual-bell.store'), ['sound' => ''])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('sound');

        $this->assertDatabaseCount('bell_histories', 0);
    }

    public function test_authenticated_operator_can_stream_the_selected_bell_audio(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('bells/morning-bell.mp4', 'audio');
        Setting::current()->update(['selected_sound' => 'bells/morning-bell.mp4']);

        $this->actingAs(User::factory()->create())
            ->get(route('manual-bell.audio', ['sound' => 'bells/morning-bell.mp4']))
            ->assertOk()
            ->assertHeader('Content-Type', 'audio/mp4')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_guest_cannot_stream_manual_bell_audio(): void
    {
        $this->get(route('manual-bell.audio'))
            ->assertRedirect(route('login'));
    }

    public function test_manual_audio_endpoint_rejects_files_outside_bell_storage(): void
    {
        Storage::fake('local');

        $this->actingAs(User::factory()->create())
            ->getJson(route('manual-bell.audio', ['sound' => '../.env']))
            ->assertUnprocessable()
            ->assertInvalid('sound');
    }

    public function test_browser_manual_playback_records_success_without_running_server_audio(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('bells/morning-bell.mp3', 'audio');
        Process::fake();

        $this->actingAs(User::factory()->create())
            ->post(route('manual-bell.store'), [
                'sound' => 'bells/morning-bell.mp3',
                'browser_status' => 'success',
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success', 'Bel berhasil diputar melalui browser.');

        Process::assertNothingRan();
        $this->assertDatabaseHas('bell_histories', [
            'operation' => 'manual',
            'sound' => 'bells/morning-bell.mp3',
            'status' => 'success',
        ]);
    }

    public function test_browser_manual_playback_records_a_failure_when_the_browser_cannot_play_audio(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('bells/morning-bell.mp3', 'audio');
        Process::fake();

        $this->actingAs(User::factory()->create())
            ->post(route('manual-bell.store'), [
                'sound' => 'bells/morning-bell.mp3',
                'browser_status' => 'failed',
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error', 'Browser tidak dapat memutar audio. Periksa perangkat audio dan format file.');

        Process::assertNothingRan();
        $this->assertDatabaseHas('bell_histories', [
            'operation' => 'manual',
            'sound' => 'bells/morning-bell.mp3',
            'status' => 'failed',
        ]);
    }

    public function test_manual_bell_uses_the_windows_audio_driver_when_running_on_windows(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('bells/morning-bell.mp3', 'audio');
        Setting::current()->update(['selected_sound' => 'bells/morning-bell.mp3']);
        Process::fake();

        $this->actingAs(User::factory()->create())
            ->post(route('manual-bell.store'), ['sound' => 'bells/morning-bell.mp3'])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success', 'Bel berhasil diputar.');

        Process::assertRan(fn ($process): bool => (
            ($process->environment['SDL_AUDIODRIVER'] ?? null) === (
                PHP_OS_FAMILY === 'Windows' ? 'directsound' : null
            )
            && ! in_array('-t', $process->command, true)
        ));
        $this->assertDatabaseHas('bell_histories', [
            'operation' => 'manual',
            'sound' => 'bells/morning-bell.mp3',
            'status' => 'success',
        ]);
    }

    public function test_audio_upload_accepts_an_mp4_audio_container_named_as_an_mp3(): void
    {
        Storage::fake('local');
        $mp4Container = "\x00\x00\x00\x18ftypisom\x00\x00\x00\x00isommp42";
        $sound = UploadedFile::fake()
            ->createWithContent('school-bell.mp3', $mp4Container)
            ->mimeType('video/mp4');

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('settings.sounds.store'), ['sound' => $sound])
            ->assertRedirect()
            ->assertSessionHas('success', 'File suara berhasil diunggah.');

        $uploadedFiles = Storage::disk('local')->files('bells');
        $this->assertCount(1, $uploadedFiles);
        $this->assertSame('mp4', pathinfo($uploadedFiles[0], PATHINFO_EXTENSION));
        $this->assertSame($uploadedFiles[0], Setting::current()->selected_sound);
        Storage::disk('local')->assertExists($uploadedFiles[0]);
    }

    public function test_browser_alarm_is_available_when_automatic_mode_is_enabled(): void
    {
        Storage::fake('local');
        $sound = 'bells/morning-bell.mp3';
        Storage::disk('local')->put($sound, 'audio');
        $schedule = BellSchedule::factory()->create([
            'time' => '08:00:00',
            'days' => [2],
            'sound' => $sound,
        ]);
        Setting::current()->update([
            'automatic_enabled' => true,
            'timezone' => 'Asia/Jakarta',
        ]);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Aktifkan alarm di perangkat ini')
            ->assertSee('data-auto-alarm')
            ->assertSee($sound)
            ->assertViewHas('autoBellSchedules');
        $this->assertSame([
            'id' => $schedule->id,
            'name' => $schedule->name,
            'time' => '08:00',
            'days' => [2],
            'sound' => $sound,
        ], $response->viewData('autoBellSchedules')->first());
    }

    public function test_browser_alarm_playback_is_recorded_once_for_a_valid_schedule(): void
    {
        Storage::fake('local');
        $sound = 'bells/morning-bell.mp3';
        Storage::disk('local')->put($sound, 'audio');
        $this->travelTo(Carbon::parse('2026-12-01 08:00:00', 'Asia/Jakarta'));
        $schedule = BellSchedule::factory()->create([
            'time' => '08:00:00',
            'days' => [2],
            'sound' => $sound,
        ]);
        Setting::current()->update([
            'automatic_enabled' => true,
            'timezone' => 'Asia/Jakarta',
        ]);
        $operator = User::factory()->create();
        $payload = [
            'scheduled_for' => '2026-12-01 08:00:00',
            'status' => 'success',
        ];

        $this->actingAs($operator)
            ->postJson(route('schedules.playback-history', $schedule), $payload)
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('message', 'Alarm otomatis berhasil diputar melalui browser.');
        $this->postJson(route('schedules.playback-history', $schedule), $payload)
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseCount('bell_histories', 1);
        $this->assertDatabaseHas('bell_histories', [
            'bell_schedule_id' => $schedule->id,
            'user_id' => $operator->id,
            'operation' => 'automatic',
            'sound' => $sound,
            'scheduled_for' => '2026-12-01 08:00:00',
            'status' => 'success',
        ]);
    }

    public function test_browser_alarm_playback_rejects_a_time_that_does_not_match_the_schedule(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 08:00:00', 'Asia/Jakarta'));
        $schedule = BellSchedule::factory()->create([
            'time' => '08:00:00',
            'days' => [2],
        ]);
        Setting::current()->update(['timezone' => 'Asia/Jakarta']);

        $this->actingAs(User::factory()->create())
            ->postJson(route('schedules.playback-history', $schedule), [
                'scheduled_for' => '2026-12-01 09:00:00',
                'status' => 'success',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('scheduled_for');

        $this->assertDatabaseCount('bell_histories', 0);
    }

    public function test_browser_alarm_is_not_shown_when_automatic_mode_is_disabled(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('data-auto-alarm')
            ->assertDontSee('Aktifkan alarm di perangkat ini');
    }

    public function test_browser_alarm_activation_is_disabled_without_active_schedules(): void
    {
        Setting::current()->update(['automatic_enabled' => true]);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-enable-auto-alarm disabled', false)
            ->assertSee('Belum ada jadwal aktif.');
    }

    public function test_browser_alarm_failure_is_saved_in_history(): void
    {
        Storage::fake('local');
        $sound = 'bells/morning-bell.mp3';
        Storage::disk('local')->put($sound, 'audio');
        $this->travelTo(Carbon::parse('2026-12-01 08:00:00', 'Asia/Jakarta'));
        $schedule = BellSchedule::factory()->create([
            'time' => '08:00:00',
            'days' => [2],
            'sound' => $sound,
        ]);
        Setting::current()->update(['timezone' => 'Asia/Jakarta']);

        $this->actingAs(User::factory()->create())
            ->postJson(route('schedules.playback-history', $schedule), [
                'scheduled_for' => '2026-12-01 08:00:00',
                'status' => 'failed',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'failed')
            ->assertJsonPath('message', 'Browser tidak dapat memutar alarm otomatis. Periksa perangkat audio.');

        $this->assertDatabaseHas('bell_histories', [
            'bell_schedule_id' => $schedule->id,
            'operation' => 'automatic',
            'sound' => $sound,
            'status' => 'failed',
        ]);
    }

    public function test_guest_cannot_record_browser_alarm_playback(): void
    {
        $schedule = BellSchedule::factory()->create();

        $this->postJson(route('schedules.playback-history', $schedule), [
            'scheduled_for' => '2026-12-01 08:00:00',
            'status' => 'success',
        ])->assertUnauthorized();

        $this->assertDatabaseCount('bell_histories', 0);
    }
}
