document.querySelectorAll('[data-clock]').forEach((clock) => {
    const timezone = clock.dataset.timezone;
    const formatter = new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        hour: '2-digit',
        hour12: false,
        minute: '2-digit',
        month: '2-digit',
        second: '2-digit',
        timeZone: timezone,
        year: 'numeric',
    });

    const updateClock = () => {
        clock.textContent = formatter.format(new Date());
    };

    updateClock();
    window.setInterval(updateClock, 1000);
});

document.querySelectorAll('[data-manual-bell-form]').forEach((form) => {
    const submitButton = form.querySelector('button[type="submit"]');
    const browserStatus = form.querySelector('input[name="browser_status"]');
    const soundSelect = form.querySelector('select[name="sound"]');

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (submitButton.disabled) {
            return;
        }

        submitButton.disabled = true;

        const statusMessage = document.querySelector('[data-manual-bell-status]');
        const sound = soundSelect.value || form.dataset.defaultSound;
        const audioUrl = new URL(form.dataset.audioUrl, window.location.href);

        if (sound) {
            audioUrl.searchParams.set('sound', sound);
        }

        const volume = Number(form.dataset.volume);
        const audio = new Audio(audioUrl);

        audio.preload = 'auto';
        audio.volume = volume / 100;
        statusMessage.textContent = 'Memutar seluruh file suara...';

        const playbackSucceeded = await playAudioToEnd(audio);

        browserStatus.value = playbackSucceeded ? 'success' : 'failed';
        audio.removeAttribute('src');
        audio.load();
        form.submit();
    });
});

const playAudioToEnd = (audio) => new Promise((resolve) => {
    let isFinished = false;

    const finish = (succeeded) => {
        if (isFinished) {
            return;
        }

        isFinished = true;
        audio.pause();
        resolve(succeeded);
    };

    audio.addEventListener('ended', () => finish(true), { once: true });
    audio.addEventListener('error', () => finish(false), { once: true });

    let playback;

    try {
        playback = audio.play();
    } catch {
        finish(false);
        return;
    }

    Promise.resolve(playback)
        .catch(() => finish(false));
});

const autoAlarm = document.querySelector('[data-auto-alarm]');

if (autoAlarm) {
    const enableButton = autoAlarm.querySelector('[data-enable-auto-alarm]');
    const statusMessage = autoAlarm.querySelector('[data-auto-alarm-status]');
    const schedulesElement = autoAlarm.querySelector('[data-auto-bell-schedules]');
    const schedules = JSON.parse(schedulesElement.textContent);

    if (schedules.length === 0) {
        enableButton.disabled = true;
        statusMessage.textContent = 'Belum ada jadwal aktif.';
    } else {
        enableButton.addEventListener('click', async () => {
            enableButton.disabled = true;

            try {
                const AudioContextConstructor = window.AudioContext || window.webkitAudioContext;

                if (!AudioContextConstructor) {
                    throw new Error('Browser ini belum mendukung alarm otomatis.');
                }

                const audioContext = new AudioContextConstructor();
                await audioContext.resume();

                if (audioContext.state !== 'running') {
                    throw new Error('Browser belum mengizinkan pemutaran audio.');
                }

                enableButton.textContent = 'Alarm aktif di perangkat ini';
                statusMessage.textContent = 'Alarm siap. Biarkan Dashboard terbuka di perangkat ini.';

                const schedulePlaybackQueue = { current: Promise.resolve() };
                const scheduledOccurrences = new Set();
                const timezone = autoAlarm.dataset.timezone;
                const volume = Number(autoAlarm.dataset.volume) / 100;
                const audioUrl = autoAlarm.dataset.audioUrl;
                const historyUrl = autoAlarm.dataset.historyUrl;
                const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
                const clock = new Intl.DateTimeFormat('en-US', {
                    day: '2-digit',
                    hour: '2-digit',
                    hourCycle: 'h23',
                    minute: '2-digit',
                    month: '2-digit',
                    second: '2-digit',
                    timeZone: timezone,
                    weekday: 'short',
                    year: 'numeric',
                });
                const weekdayNumbers = {
                    Mon: 1,
                    Tue: 2,
                    Wed: 3,
                    Thu: 4,
                    Fri: 5,
                    Sat: 6,
                    Sun: 7,
                };

                const checkDueSchedules = () => {
                    if (document.hidden || audioContext.state !== 'running') {
                        return;
                    }

                    const timeParts = clock.formatToParts(new Date()).reduce((parts, part) => {
                        parts[part.type] = part.value;

                        return parts;
                    }, {});
                    const currentTime = `${timeParts.hour}:${timeParts.minute}`;
                    const occurrenceDate = `${timeParts.year}-${timeParts.month}-${timeParts.day}`;

                    schedules.forEach((schedule) => {
                        const occurrence = `${occurrenceDate} ${schedule.time}:00`;
                        const occurrenceKey = `${schedule.id}:${occurrence}`;

                        if (
                            schedule.time.slice(0, 5) !== currentTime
                            || !schedule.days.includes(weekdayNumbers[timeParts.weekday])
                            || scheduledOccurrences.has(occurrenceKey)
                        ) {
                            return;
                        }

                        scheduledOccurrences.add(occurrenceKey);
                        schedulePlaybackQueue.current = schedulePlaybackQueue.current.then(() =>
                            playScheduledBell({
                                audioContext,
                                audioUrl,
                                csrfToken,
                                historyUrl,
                                occurrence,
                                schedule,
                                statusMessage,
                                volume,
                            })
                        );
                    });
                };

                window.setInterval(checkDueSchedules, 1000);
                document.addEventListener('visibilitychange', checkDueSchedules);
                checkDueSchedules();
            } catch (error) {
                enableButton.disabled = false;
                statusMessage.textContent = error.message || 'Alarm otomatis tidak dapat diaktifkan.';
            }
        });
    }
}

const playScheduledBell = async ({
    audioContext,
    audioUrl,
    csrfToken,
    historyUrl,
    occurrence,
    schedule,
    statusMessage,
    volume,
}) => {
    let playbackStatus = 'failed';

    try {
        if (!schedule.sound) {
            throw new Error('Pilih file suara untuk jadwal ini.');
        }

        const soundUrl = new URL(audioUrl, window.location.href);
        soundUrl.searchParams.set('sound', schedule.sound);

        const response = await fetch(soundUrl);

        if (!response.ok) {
            throw new Error('File suara jadwal tidak dapat dibuka.');
        }

        const audioBuffer = await audioContext.decodeAudioData(await response.arrayBuffer());
        const source = audioContext.createBufferSource();
        const volumeControl = audioContext.createGain();

        source.buffer = audioBuffer;
        volumeControl.gain.value = Math.max(0, Math.min(1, volume));
        source.connect(volumeControl);
        volumeControl.connect(audioContext.destination);

        statusMessage.textContent = `Alarm berbunyi: ${schedule.name}`;

        await new Promise((resolve) => {
            source.addEventListener('ended', resolve, { once: true });
            source.start();
        });

        playbackStatus = 'success';
    } catch (error) {
        statusMessage.textContent = error.message || `Alarm ${schedule.name} gagal diputar.`;
    }

    try {
        const response = await fetch(historyUrl.replace('__schedule__', schedule.id), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                scheduled_for: occurrence,
                status: playbackStatus,
            }),
        });

        if (!response.ok) {
            throw new Error('Riwayat alarm otomatis tidak dapat disimpan.');
        }

        const result = await response.json();
        statusMessage.textContent = result.message;
    } catch (error) {
        statusMessage.textContent = error.message || 'Riwayat alarm otomatis tidak dapat disimpan.';
    }
};
