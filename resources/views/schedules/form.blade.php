<form class="panel stack-form form-panel" method="POST" action="{{ $action }}">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div class="form-grid">
        <label class="field-full">
            <span>Nama kegiatan</span>
            <input name="name" type="text" value="{{ old('name', $schedule->name) }}" placeholder="Contoh: Bel masuk" maxlength="255" required>
        </label>
        <label>
            <span>Waktu</span>
            <input name="time" type="time" value="{{ old('time', $schedule->time ? substr($schedule->time, 0, 5) : '') }}" required>
        </label>
        <label>
            <span>Suara untuk jadwal ini</span>
            <select name="sound" required>
                <option value="" disabled @selected(old('sound', $schedule->sound) === null)>Pilih suara</option>
                @foreach($soundFiles as $soundFile)
                    <option value="{{ $soundFile }}" @selected(old('sound', $schedule->sound) === $soundFile)>{{ basename($soundFile) }}</option>
                @endforeach
            </select>
            @if($soundFiles === [])
                <small class="field-hint">Unggah file suara terlebih dahulu di Pengaturan.</small>
            @endif
        </label>
        <fieldset class="field-full day-fieldset">
            <legend>Hari pelaksanaan</legend>
            <div class="day-options">
                @foreach($dayNames as $day => $dayName)
                    <label class="checkbox-row">
                        <input type="checkbox" name="days[]" value="{{ $day }}" @checked(in_array($day, old('days', $schedule->days ?? []), false))>
                        <span>{{ $dayName }}</span>
                    </label>
                @endforeach
            </div>
        </fieldset>
        <div class="field-full">
            <span class="field-label">Status jadwal</span>
            <label class="checkbox-row">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $schedule->is_active ?? true))>
                <span>Jadwal aktif</span>
            </label>
        </div>
    </div>

    <div class="form-actions">
        <a class="button button-quiet" href="{{ route('schedules.index') }}">Batal</a>
        <button class="button button-primary" type="submit">Simpan jadwal</button>
    </div>
</form>
