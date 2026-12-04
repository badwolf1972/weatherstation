(() => {
    'use strict';

    const NS = 'http://www.w3.org/2000/svg';
    const LINE = '#4a9de8';

    const $ = id => document.getElementById(id);

    let requestId = 0;
    let historicalSensors = [];
    let stationMetrics = [];

    const SENSOR_METRICS = {
        temperature: 'Temperature',
        humidity: 'Humidity',
        soil_moisture: 'Soil moisture',
        pm25: 'PM2.5',
        pm25_average: 'PM2.5 (24-hour average)',
        aqi: 'Air quality index',
        rssi: 'Signal strength (RSSI)',
        battery_code: 'Battery status code',
        availability: 'Sensor availability'
    };

    function sensorKey(sensor) {
        return sensor.sensor_model + ':' + sensor.sensor_id;
    }

    function selectedSensor() {

        const source = $('ws-history-source').value;

        return historicalSensors.find(
            sensor => sensorKey(sensor) === source
        ) || null;
    }

    async function loadHistoricalSensors() {

        const selector = $('ws-history-source');

        try {

            const sensors = await api('history/sensors');

            const previous = selector.value;

            historicalSensors = sensors;

            selector.replaceChildren(
                new Option('Main weather station', 'station')
            );

            sensors.forEach(sensor => {

                let label = sensor.name;

                if (sensor.name !== sensor.default_name) {
                    label += ' (' + sensor.default_name + ')';
                }

                label += ' [' + sensor.sensor_id + ']';

                selector.add(
                    new Option(label, sensorKey(sensor))
                );
            });

            if (Array.from(selector.options).some(
                option => option.value === previous
            )) {
                selector.value = previous;
            }

            return true;

        } catch (error) {

            console.error(
                'WeatherStation sensor discovery:',
                error
            );

            return false;
        }
    }

    function updateMetricSelector() {

        const selector = $('ws-history-metric');
        const previous = selector.value;
        const sensor = selectedSensor();

        selector.replaceChildren();

        if (!sensor) {

            stationMetrics.forEach(node => {
                selector.appendChild(node.cloneNode(true));
            });

        } else {

            sensor.metrics.forEach(metric => {

                if (SENSOR_METRICS[metric]) {
                    selector.add(
                        new Option(
                            SENSOR_METRICS[metric],
                            metric
                        )
                    );
                }
            });
        }

        if (Array.from(selector.options).some(
            option => option.value === previous
        )) {
            selector.value = previous;
        }
    }

    function svgElement(tag, attributes = {}, text = null) {
        const element = document.createElementNS(NS, tag);

        Object.entries(attributes).forEach(([key, value]) => {
            element.setAttribute(key, String(value));
        });

        if (text !== null) {
            element.textContent = text;
        }

        return element;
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

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.error || 'HTTP ' + response.status
            );
        }

        return result.data;
    }

    function displayUnit(unit, preferences) {

        switch (unit) {
            case 'C':
                return '°' + (preferences.temperature || 'C');

            case 'm/s':
                return preferences.wind || 'mph';

            case 'hPa':
                return preferences.pressure || 'hPa';

            default:
                return unit;
        }
    }

    function convert(value, unit, preferences) {

        if (value === null || value === undefined) {
            return null;
        }

        value = Number(value);

        if (!Number.isFinite(value)) {
            return null;
        }

        if (unit === 'C' && preferences.temperature === 'F') {
            return value * 9 / 5 + 32;
        }

        if (unit === 'm/s') {
            switch (preferences.wind || 'mph') {
                case 'mph': return value * 2.236936;
                case 'km/h': return value * 3.6;
                case 'kn': return value * 1.943844;
                default: return value;
            }
        }

        if (unit === 'hPa') {
            switch (preferences.pressure) {
                case 'inHg': return value * 0.029529983;
                case 'kPa': return value / 10;
                default: return value;
            }
        }

        return value;
    }

    function format(value, unit) {

        if (value === null || !Number.isFinite(value)) {
            return '--';
        }

        if (unit === 'code') {
            return value.toFixed(0);
        }

        let decimals = 1;

        if (unit === 'kPa') {
            decimals = 3;
        } else if ([
            'inHg', 'mph', 'km/h', 'm/s', 'kn'
        ].includes(unit)) {
            decimals = 2;
        }

        return value.toFixed(decimals)
            + (unit ? ' ' + unit : '');
    }

    function dateInputValue(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');

        return `${year}-${month}-${day}`;
    }

    function getRange() {

        const selected = $('ws-history-range').value;

        if (selected !== 'custom') {

            const to = Math.floor(Date.now() / 1000);

            return {
                from: to - Number(selected),
                to
            };
        }

        const fromValue = $('ws-history-from').value;
        const toValue = $('ws-history-to').value;

        if (!fromValue || !toValue) {
            throw new Error('Please select both dates.');
        }

        const fromDate = new Date(fromValue + 'T00:00:00');
        const toDate = new Date(toValue + 'T00:00:00');

        toDate.setDate(toDate.getDate() + 1);

        const from = Math.floor(fromDate.getTime() / 1000);
        const to = Math.floor(toDate.getTime() / 1000);

        if (!Number.isFinite(from) || !Number.isFinite(to)
            || to <= from) {
            throw new Error('Invalid date range.');
        }

        if (to - from > 366 * 86400) {
            throw new Error('Maximum date range is 366 days.');
        }

        return { from, to };
    }

    function resolutionLabel(seconds) {

        if (seconds < 3600) {
            return seconds / 60 + '-minute resolution';
        }

        if (seconds < 86400) {
            return seconds / 3600 + '-hour resolution';
        }

        return 'Daily resolution (UTC)';
    }

    function drawChart(data, preferences) {

        const container = $('ws-history-chart');
        const tooltip = $('ws-history-tooltip');

        container.replaceChildren();
        tooltip.hidden = true;

        const unit = displayUnit(data.unit, preferences);

        const isBattery = data.metric === 'battery_code';
        const isAvailability = data.metric === 'availability';

        const points = data.points.map(point => ({
            timestamp: point.timestamp,
            average: convert(
                isBattery ? point.latest : point.average,
                data.unit,
                preferences
            ),
            min: convert(point.min, data.unit, preferences),
            max: convert(point.max, data.unit, preferences),
            samples: point.samples
        }));

        const valid = points.filter(point => point.average !== null);

        if (!valid.length) {
            $('ws-history-status').textContent =
                'No recorded measurements in this date range.';
            return;
        }

        const width = 1000;
        const height = 280;

        const left = 82;
        const right = 24;
        const top = 24;
        const bottom = 52;

        const plotWidth = width - left - right;
        const plotHeight = height - top - bottom;

        let min = Math.min(...valid.map(point => point.min));
        let max = Math.max(...valid.map(point => point.max));

        const padding = max === min
            ? Math.max(Math.abs(max) * 0.02, 0.5)
            : (max - min) * 0.12;

        min -= padding;
        max += padding;

        // These measurements cannot be negative.
        if ([
            'outdoor_humidity',
            'indoor_humidity',
            'vpd',
            'pressure_relative',
            'pressure_absolute',
            'wind_speed',
            'wind_gust',
            'wind_daily_max',
            'solar_radiation',
            'uv_index',
            'humidity',
            'soil_moisture',
            'pm25',
            'pm25_average',
            'aqi'
        ].includes(data.metric)) {
            min = Math.max(0, min);
        }

        // Humidity and soil moisture percentage limits.
        if ([
            'outdoor_humidity',
            'indoor_humidity',
            'humidity',
            'soil_moisture'
        ].includes(data.metric)) {
            max = Math.min(100, max);
        }

        if (isBattery) {
            min = Math.max(0, Math.floor(min));
            max = Math.max(min + 1, Math.ceil(max));
        }

        if (isAvailability) {
            min = 0;
            max = 100;
        }

        const start = points[0].timestamp;

        const end = Math.max(
            data.to,
            start + data.resolution
        );

        const x = timestamp =>
            left + (timestamp - start)
            / (end - start) * plotWidth;

        const y = value =>
            top + (max - value)
            / (max - min) * plotHeight;

        const svg = svgElement('svg', {
            viewBox: `0 0 ${width} ${height}`,
            role: 'img',
            'aria-label': $('ws-history-title').textContent
        });

        // Horizontal grid and measurement labels.

        const tickCount = isBattery ? max - min : 5;

        for (let i = 0; i <= tickCount; i++) {

            const value = max - (max - min) * i / tickCount;
            const position = y(value);

            svg.appendChild(svgElement('line', {
                x1: left,
                x2: width - right,
                y1: position,
                y2: position,
                stroke: 'currentColor',
                opacity: 0.12
            }));

            svg.appendChild(svgElement('text', {
                x: left - 12,
                y: position + 4,
                'text-anchor': 'end',
                'font-size': 12,
                fill: 'currentColor'
            }, format(value, unit)));
        }

        // Time axis.

        const duration = data.to - data.from;

        for (let i = 0; i <= 5; i++) {

            const timestamp = start + (end - start) * i / 5;
            const position = x(timestamp);
            const date = new Date(timestamp * 1000);

            const label = duration <= 86400
                ? date.toLocaleTimeString([], {
                    hour: '2-digit',
                    minute: '2-digit'
                })
                : date.toLocaleDateString([], {
                    day: 'numeric',
                    month: 'short'
                });

            svg.appendChild(svgElement('line', {
                x1: position,
                x2: position,
                y1: top,
                y2: height - bottom,
                stroke: 'currentColor',
                opacity: 0.08
            }));

            svg.appendChild(svgElement('text', {
                x: position,
                y: height - 22,
                'text-anchor': 'middle',
                'font-size': 12,
                fill: 'currentColor'
            }, label));
        }

        // Separate continuous segments at missing readings.

        const segments = [];
        let segment = [];

        points.forEach(point => {

            if (point.average === null) {

                if (segment.length) {
                    segments.push(segment);
                    segment = [];
                }

            } else {
                segment.push(point);
            }
        });

        if (segment.length) {
            segments.push(segment);
        }

        segments.forEach(group => {

            const upper = group.map(point =>
                `${x(point.timestamp)},${y(point.max)}`
            );

            const lower = [...group].reverse().map(point =>
                `${x(point.timestamp)},${y(point.min)}`
            );

            svg.appendChild(svgElement('polygon', {
                points: upper.concat(lower).join(' '),
                fill: LINE,
                opacity: 0.20
            }));

            if (group.length === 1) {

                const point = group[0];

                svg.appendChild(svgElement('circle', {
                    cx: x(point.timestamp),
                    cy: y(point.average),
                    r: 3,
                    fill: LINE
                }));

            } else {

                svg.appendChild(svgElement('polyline', {
                    points: group.flatMap((point, index) => {

                        const current =
                            `${x(point.timestamp)},${y(point.average)}`;

                        if (isBattery && index > 0) {
                            return [
                                `${x(point.timestamp)},${y(group[index - 1].average)}`,
                                current
                            ];
                        }

                        return [current];

                    }).join(' '),
                    fill: 'none',
                    stroke: LINE,
                    'stroke-width': 2.5,
                    'stroke-linejoin': 'round',
                    'stroke-linecap': 'round'
                }));
            }
        });

        // Interactive crosshair.

        const crosshair = svgElement('line', {
            y1: top,
            y2: height - bottom,
            stroke: 'currentColor',
            opacity: 0.45,
            'stroke-dasharray': '4 4',
            visibility: 'hidden'
        });

        const marker = svgElement('circle', {
            r: 4,
            fill: LINE,
            visibility: 'hidden'
        });

        svg.appendChild(crosshair);
        svg.appendChild(marker);

        const overlay = svgElement('rect', {
            x: left,
            y: top,
            width: plotWidth,
            height: plotHeight,
            fill: 'transparent'
        });

        overlay.addEventListener('pointermove', event => {

            const matrix = svg.getScreenCTM();

            if (!matrix) return;

            const position = new DOMPoint(
                event.clientX,
                event.clientY
            ).matrixTransform(matrix.inverse());

            const timestamp = start
                + (position.x - left)
                / plotWidth * (end - start);

            const index = Math.max(
                0,
                Math.min(
                    points.length - 1,
                    Math.round(
                        (timestamp - start) / data.resolution
                    )
                )
            );

            const point = points[index];
            const px = x(point.timestamp);

            crosshair.setAttribute('x1', px);
            crosshair.setAttribute('x2', px);
            crosshair.setAttribute('visibility', 'visible');

            if (point.average !== null) {

                marker.setAttribute('cx', px);
                marker.setAttribute('cy', y(point.average));
                marker.setAttribute('visibility', 'visible');

            } else {
                marker.setAttribute('visibility', 'hidden');
            }

            tooltip.textContent =
                new Date(point.timestamp * 1000).toLocaleString()
                + (isBattery ? '\nLatest code: ' : '\nAverage: ')
                + format(point.average, unit)
                + '\nMinimum: ' + format(point.min, unit)
                + '\nMaximum: ' + format(point.max, unit)
                + '\nSamples: ' + point.samples;

            tooltip.hidden = false;

            const panel = tooltip.parentElement;
            const rect = panel.getBoundingClientRect();

            tooltip.style.left = Math.max(
                8,
                Math.min(
                    event.clientX - rect.left + 15,
                    rect.width - tooltip.offsetWidth - 8
                )
            ) + 'px';

            tooltip.style.top = Math.max(
                8,
                event.clientY - rect.top
                - tooltip.offsetHeight - 12
            ) + 'px';
        });

        overlay.addEventListener('pointerleave', () => {
            tooltip.hidden = true;
            crosshair.setAttribute('visibility', 'hidden');
            marker.setAttribute('visibility', 'hidden');
        });

        svg.appendChild(overlay);
        container.appendChild(svg);
    }

    async function loadHistory() {

        const currentRequest = ++requestId;
        const button = $('ws-history-load');
        const status = $('ws-history-status');
        const selector = $('ws-history-metric');

        button.disabled = true;

        $('ws-history-avg-label').textContent =
            selector.value === 'battery_code'
                ? 'Latest code' : 'Average';

        $('ws-history-legend-label').textContent =
            selector.value === 'battery_code'
                ? 'Latest code' : 'Average reading';

        status.textContent = 'Loading historical data...';

        $('ws-history-chart').replaceChildren();
        $('ws-history-tooltip').hidden = true;
        $('ws-history-resolution').textContent = '';

        [
            'ws-history-min',
            'ws-history-avg',
            'ws-history-max',
            'ws-history-count'
        ].forEach(id => {
            $(id).textContent = '--';
        });

        try {

            const range = getRange();

            const query = new URLSearchParams({
                metric: selector.value,
                from: String(range.from),
                to: String(range.to)
            });

            const sensor = selectedSensor();

            if (sensor) {

                query.set('sensor_id', sensor.sensor_id);
                query.set('sensor_model', sensor.sensor_model);
            }

            const measurement =
                selector.options[selector.selectedIndex].text;

            const title = sensor
                ? sensor.name + ' — ' + measurement
                : measurement;

            const [data, configuration] = await Promise.all([
                api('history?' + query.toString()),
                api('configuration')
            ]);

            if (currentRequest !== requestId) return;

            const preferences = configuration.units || {};
            const unit = displayUnit(data.unit, preferences);

            $('ws-history-title').textContent = title;

            const stats = data.statistics;
            const isBattery = data.metric === 'battery_code';

            $('ws-history-avg-label').textContent =
                isBattery ? 'Latest code' : 'Average';

            $('ws-history-legend-label').textContent =
                isBattery ? 'Latest code' : 'Average reading';

            $('ws-history-min').textContent = format(
                convert(stats.min, data.unit, preferences),
                unit
            );

            $('ws-history-avg').textContent = format(
                convert(
                    isBattery ? stats.latest : stats.average,
                    data.unit,
                    preferences
                ),
                unit
            );

            $('ws-history-max').textContent = format(
                convert(stats.max, data.unit, preferences),
                unit
            );

            $('ws-history-count').textContent =
                stats.samples.toLocaleString();

            status.textContent =
                new Date(data.from * 1000).toLocaleString()
                + ' — '
                + new Date(data.to * 1000).toLocaleString();

            $('ws-history-resolution').textContent =
                resolutionLabel(data.resolution)
                + ' · ' + stats.samples.toLocaleString()
                + ' valid observations';

            drawChart(data, preferences);

            if (data.metric === 'battery_code') {
                $('ws-history-resolution').textContent +=
                    ' · Raw battery codes, not percentages';
            }

            if (data.metric === 'availability') {
                $('ws-history-resolution').textContent +=
                    ' · Gateway-observed availability';
            }

        } catch (error) {

            if (currentRequest !== requestId) return;

            status.textContent =
                'Unable to load history: ' + error.message;

            console.error('WeatherStation history:', error);

        } finally {

            if (currentRequest === requestId) {
                button.disabled = false;
            }
        }
    }

    function init() {

        const page = document.querySelector(
            '[data-ws-page="history"]'
        );

        if (!page) return;

        stationMetrics = Array.from(
            $('ws-history-metric').children
        ).map(node => node.cloneNode(true));

        $('ws-history-source').addEventListener(
            'change',
            () => {
                updateMetricSelector();
                loadHistory();
            }
        );

        const today = new Date();
        const yesterday = new Date();

        yesterday.setDate(yesterday.getDate() - 1);

        $('ws-history-from').value = dateInputValue(yesterday);
        $('ws-history-to').value = dateInputValue(today);

        $('ws-history-load').addEventListener(
            'click',
            loadHistory
        );

        $('ws-history-metric').addEventListener(
            'change',
            loadHistory
        );

        $('ws-history-range').addEventListener('change', () => {

            const custom = $('ws-history-range').value === 'custom';

            $('ws-history-custom').hidden = !custom;

            if (!custom) {
                loadHistory();
            }
        });

        document.querySelector('[data-ws-target="history"]')
            .addEventListener('click', async () => {

                await loadHistoricalSensors();

                updateMetricSelector();

                loadHistory();
            });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
