(function () {
    'use strict';

    const metrics = {
        outdoor_temp: 'Outdoor temperature',
        indoor_temp: 'Indoor temperature',
        outdoor_humidity: 'Outdoor humidity',
        indoor_humidity: 'Indoor humidity',
        feels_like: 'Feels like',
        dew_point: 'Dew point',
        pressure_relative: 'Relative pressure',
        pressure_absolute: 'Absolute pressure',
        wind_speed: 'Wind speed',
        wind_gust: 'Wind gust',
        solar_radiation: 'Solar radiation',
        uv_index: 'UV index',
        vpd: 'Vapour pressure deficit'
    };

    let preferences = {
        station_timezone: 'UTC',
        station_hemisphere: 'north',
        units: {
            temperature: 'C',
            wind: 'mph',
            rain: 'mm',
            pressure: 'hPa'
        }
    };

    function element(id) {
        return document.getElementById(id);
    }

    function setText(id, value) {
        const target = element(id);

        if (target) {
            target.textContent = value;
        }
    }

    function valid(value) {
        return value !== null &&
            value !== undefined &&
            value !== '' &&
            Number.isFinite(Number(value));
    }

    function format(value, decimals = 1) {
        if (!valid(value)) {
            return '—';
        }

        return Number(value).toFixed(decimals);
    }

    function measurement(value, unit) {

        if (!valid(value)) {
            return '—';
        }

        let number = Number(value);
        let displayUnit = unit;
        let decimals = 1;

        const units = preferences.units;

        switch (unit) {

            case 'C':
                if (units.temperature === 'F') {
                    number = number * 9 / 5 + 32;
                    displayUnit = '°F';
                } else {
                    displayUnit = '°C';
                }
                break;

            case 'm/s':
                displayUnit = units.wind || 'mph';
                decimals = 2;

                if (displayUnit === 'mph') {
                    number *= 2.236936292;
                } else if (displayUnit === 'km/h') {
                    number *= 3.6;
                } else if (displayUnit === 'kn') {
                    number *= 1.943844492;
                }
                break;

            case 'mm':
            case 'mm/h':
                if (units.rain === 'in') {
                    number /= 25.4;
                    displayUnit = unit === 'mm'
                        ? 'in'
                        : 'in/h';

                    decimals = 3;
                }
                break;

            case 'hPa':
                displayUnit = units.pressure || 'hPa';

                if (displayUnit === 'inHg') {
                    number *= 0.029529983;
                    decimals = 2;
                } else if (displayUnit === 'kPa') {
                    number /= 10;
                    decimals = 2;
                }
                break;

            case 'kPa':
                decimals = 3;
                break;

            case 'W/m²':
            case 'Wh/m²':
                decimals = 2;
                break;

            case '%':
                decimals = 1;
                break;

            case '':
                decimals = 1;
                break;
        }

        return format(number, decimals) +
            (displayUnit ? ' ' + displayUnit : '');
    }

    function stationDate() {

        const parts = new Intl.DateTimeFormat(
            'en-GB',
            {
                timeZone: preferences.station_timezone,
                year: 'numeric',
                month: '2-digit',
                day: '2-digit'
            }
        ).formatToParts(new Date());

        const values = {};

        parts.forEach(part => {
            values[part.type] = part.value;
        });

        return `${values.year}-${values.month}-${values.day}`;
    }

    function shiftDate(date, days) {

        const value = new Date(date + 'T12:00:00Z');

        value.setUTCDate(value.getUTCDate() + days);

        return value.toISOString().slice(0, 10);
    }

    function formatTime(timestamp) {

        if (!valid(timestamp)) {
            return '—';
        }

        return new Intl.DateTimeFormat(
            'en-GB',
            {
                timeZone: preferences.station_timezone,
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hourCycle: 'h23',
                timeZoneName: 'short'
            }
        ).format(new Date(Number(timestamp) * 1000));
    }

    function compass(degrees) {

        if (!valid(degrees)) {
            return '—';
        }

        const directions = [
            'N', 'NNE', 'NE', 'ENE',
            'E', 'ESE', 'SE', 'SSE',
            'S', 'SSW', 'SW', 'WSW',
            'W', 'WNW', 'NW', 'NNW'
        ];

        const angle = ((Number(degrees) % 360) + 360) % 360;

        const index = Math.round(angle / 22.5) % 16;

        return directions[index] + ' ' +
            format(angle, 0) + '°';
    }

    async function api(endpoint) {

        const response = await fetch(
            OC.generateUrl('/apps/weatherstation/api/' + endpoint),
            {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    requesttoken: OC.requestToken,
                    Accept: 'application/json'
                }
            }
        );

        let result;

        try {
            result = await response.json();
        } catch (error) {
            throw new Error('HTTP ' + response.status);
        }

        if (!response.ok || !result.success) {
            throw new Error(
                result.error || 'HTTP ' + response.status
            );
        }

        return result.data;
    }

    async function loadPreferences() {

        const data = await api('configuration');

        preferences = {
            ...preferences,
            ...data,
            units: {
                ...preferences.units,
                ...data.units
            }
        };
    }

    function createNode(tag, className, text) {

        const node = document.createElement(tag);

        if (className) {
            node.className = className;
        }

        if (text !== undefined) {
            node.textContent = text;
        }

        return node;
    }

    function createCard(
        icon,
        title,
        value,
        caption,
        rows = [],
        note = ''
    ) {

        const card = createNode(
            'div',
            'ws-report-card'
        );

        const heading = createNode(
            'div',
            'ws-report-card-heading'
        );

        const symbol = createNode(
            'span',
            'ws-report-card-icon',
            icon
        );

        symbol.setAttribute('aria-hidden', 'true');

        heading.append(
            symbol,
            createNode('span', '', title)
        );

        card.append(
            heading,
            createNode(
                'div',
                'ws-report-card-value',
                value
            ),
            createNode(
                'div',
                'ws-report-card-caption',
                caption
            )
        );

        if (rows.length) {

            const container = createNode(
                'div',
                'ws-report-card-rows'
            );

            rows.forEach(([label, reading]) => {

                const row = createNode(
                    'div',
                    'ws-report-card-row'
                );

                row.append(
                    createNode(
                        'span',
                        'ws-report-card-label',
                        label
                    ),
                    createNode(
                        'span',
                        'ws-report-card-reading',
                        reading
                    )
                );

                container.append(row);
            });

            card.append(container);
        }

        if (note) {
            card.append(
                createNode(
                    'p',
                    'ws-report-card-note',
                    note
                )
            );
        }

        return card;
    }



    function formatDateTime(timestamp) {

        if (!valid(timestamp)) {
            return '—';
        }

        return new Intl.DateTimeFormat(
            'en-GB',
            {
                timeZone: preferences.station_timezone,
                day: '2-digit',
                month: 'short',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hourCycle: 'h23',
                timeZoneName: 'short'
            }
        ).format(new Date(Number(timestamp) * 1000));
    }

    function formatDate(date) {

        if (!date) {
            return '—';
        }

        return new Intl.DateTimeFormat(
            'en-GB',
            {
                timeZone: 'UTC',
                day: 'numeric',
                month: 'short',
                year: 'numeric'
            }
        ).format(new Date(date + 'T12:00:00Z'));
    }

    function formatMonth(month) {

        return new Intl.DateTimeFormat(
            'en-GB',
            {
                timeZone: 'UTC',
                month: 'long',
                year: 'numeric'
            }
        ).format(new Date(month + '-01T12:00:00Z'));
    }

    function shiftMonth(month, amount) {

        const date = new Date(
            month + '-01T12:00:00Z'
        );

        date.setUTCMonth(
            date.getUTCMonth() + amount
        );

        return date.toISOString().slice(0, 7);
    }

    function getPreferences() {
        return preferences;
    }

    function setTimezone(timezone) {
        preferences.station_timezone = timezone;
    }

    window.WeatherStationReports = Object.freeze({
        metrics,
        element,
        setText,
        valid,
        format,
        measurement,
        stationDate,
        shiftDate,
        formatTime,
        compass,
        api,
        loadPreferences,
        createNode,
        createCard,
        formatDateTime,
        formatDate,
        formatMonth,
        shiftMonth,
        getPreferences,
        setTimezone
    });

})();
