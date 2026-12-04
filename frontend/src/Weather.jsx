import React, { useEffect, useState } from 'react';

const dayFormat = new Intl.DateTimeFormat(undefined, { weekday: 'short', day: 'numeric', timeZone: 'UTC' });
const measure = (value, unit) => Number.isFinite(value) ? Math.round(value) + unit : '—';

export default function Weather({ trip }) {
    const [forecast, setForecast] = useState(null);
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        const controller = new AbortController();
        let disposed = false;
        const timeout = setTimeout(() => controller.abort(), 8000);
        const params = new URLSearchParams({
            latitude: trip.latitude,
            longitude: trip.longitude,
            current: 'temperature_2m,relative_humidity_2m,wind_speed_10m',
            daily: 'temperature_2m_min,temperature_2m_max,precipitation_probability_max',
            forecast_days: '5',
            timezone: 'auto',
        });
        fetch('https://api.open-meteo.com/v1/forecast?' + params, { signal: controller.signal })
            .then(response => {
                if (!response.ok) throw new Error('Weather request failed.');
                return response.json();
            })
            .then(data => {
                if (!data.current || !Array.isArray(data.daily?.time)) throw new Error('Forecast is missing.');
                if (!disposed) setForecast(data);
            })
            .catch(() => { if (!disposed) setFailed(true); })
            .finally(() => clearTimeout(timeout));
        return () => {
            disposed = true;
            controller.abort();
            clearTimeout(timeout);
        };
    }, [trip.latitude, trip.longitude]);

    const current = forecast?.current;
    const daily = forecast?.daily;

    return <section className="surface p-4 mt-4">
        <h2 className="h4">Weather in {trip.destination}</h2>
        <p role="status">
            {current ? [
                'Now ' + measure(current.temperature_2m, '°C'),
                'Humidity ' + measure(current.relative_humidity_2m, '%'),
                'Wind ' + measure(current.wind_speed_10m, ' km/h'),
            ].join(' · ') : failed ? 'Weather is temporarily unavailable.' : 'Loading local weather…'}
        </p>
        {daily && <div className="forecast">
            {daily.time.map((date, index) => <div key={date}>
                <strong>{dayFormat.format(new Date(date + 'T12:00:00Z'))}</strong>
                <span>{measure(daily.temperature_2m_min?.[index], '°C')} / {measure(daily.temperature_2m_max?.[index], '°C')}</span>
                <small>Rain chance {measure(daily.precipitation_probability_max?.[index], '%')}</small>
            </div>)}
        </div>}
        <small><a href="https://open-meteo.com/">Weather data by Open-Meteo</a></small>
    </section>;
}
