async function showWeather(panel) {
    const status = panel.querySelector('[data-weather-status]');
    const forecast = panel.querySelector('[data-forecast]');
    const parameters = new URLSearchParams({
        latitude: panel.dataset.lat,
        longitude: panel.dataset.lon,
        current: 'temperature_2m,relative_humidity_2m,wind_speed_10m',
        daily: 'temperature_2m_min,temperature_2m_max,precipitation_probability_max',
        forecast_days: '5',
        timezone: 'auto',
    });
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 8000);
    const temperature = value => Number.isFinite(value) ? `${Math.round(value)}°C` : '—';
    const measurement = (value, unit) => Number.isFinite(value) ? `${Math.round(value)}${unit}` : '—';
    const dateFormat = new Intl.DateTimeFormat(undefined, { weekday: 'short', day: 'numeric', timeZone: 'UTC' });

    try {
        const response = await fetch(`https://api.open-meteo.com/v1/forecast?${parameters}`, {
            signal: controller.signal,
        });
        if (!response.ok) {
            throw new Error('Weather request failed');
        }
        const { current, daily } = await response.json();
        const summary = [
            `Now ${temperature(current.temperature_2m)}`,
            `Humidity ${measurement(current.relative_humidity_2m, '%')}`,
            `Wind ${measurement(current.wind_speed_10m, ' km/h')}`,
        ];
        const days = daily.time.map((date, index) => {
            const card = document.createElement('div');
            const label = document.createElement('strong');
            const range = document.createElement('span');
            const rain = document.createElement('small');
            label.textContent = dateFormat.format(new Date(`${date}T12:00:00Z`));
            range.textContent = `${temperature(daily.temperature_2m_min[index])} / ${temperature(daily.temperature_2m_max[index])}`;
            rain.textContent = `Rain chance ${measurement(daily.precipitation_probability_max[index], '%')}`;
            card.append(label, range, rain);
            return card;
        });
        forecast.replaceChildren(...days);
        status.textContent = summary.join(' · ');
    } catch {
        status.textContent = 'Weather is temporarily unavailable. You can still request this trip.';
    } finally {
        clearTimeout(timeout);
    }
}

const weatherPanel = document.querySelector('[data-weather]');
if (weatherPanel) {
    showWeather(weatherPanel);
}
