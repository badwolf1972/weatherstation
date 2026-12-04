(() => {
    'use strict';

    const NS = 'http://www.w3.org/2000/svg';

    const TYPES = [
        {
            key: 'traditional',
            label: 'Traditional',
            colour: '#4a9de8'
        },
        {
            key: 'piezo',
            label: 'Piezoelectric',
            colour: '#e58a45'
        }
    ];

    const $ = id => document.getElementById(id);

    let requestId = 0;

    async function api(endpoint) {

        const response = await fetch(
            OC.generateUrl(
                '/apps/weatherstation/api/' + endpoint
            ),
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

    function svgElement(tag, attributes = {}) {

        const element = document.createElementNS(NS, tag);

        Object.entries(attributes).forEach(([key, value]) => {
            element.setAttribute(key, String(value));
        });

        return element;
    }

    function convert(value, unit) {

        if (value === null || value === undefined) {
            return null;
        }

        const number = Number(value);

        if (!Number.isFinite(number)) {
            return null;
        }

        return unit === 'in'
            ? number / 25.4
            : number;
    }

    function format(value, unit, rate = false) {

        const number = convert(value, unit);

        if (number === null) {
            return 'Unknown';
        }

        const decimals = unit === 'in' ? 3 : 1;

        return number.toFixed(decimals)
            + ' ' + unit
            + (rate ? '/h' : '');
    }

    function stationDate(timestamp, timezone) {

        const parts = new Intl.DateTimeFormat('en-GB', {
            timeZone: timezone,
            year: 'numeric',
            month: '2-digit',
            day: '2-digit'
        }).formatToParts(new Date(timestamp * 1000));

        const values = Object.fromEntries(
            parts.map(part => [part.type, part.value])
        );

        return values.year + '-'
            + values.month + '-'
            + values.day;
    }

    function nextDate(date) {

        const value = new Date(date + 'T00:00:00Z');

        value.setUTCDate(value.getUTCDate() + 1);

        return value.toISOString().slice(0, 10);
    }

    function stationMidnight(date, timezone) {

        const target = Date.parse(date + 'T00:00:00Z');

        if (!Number.isFinite(target)) {
            throw new Error('Invalid date.');
        }

        const formatter = new Intl.DateTimeFormat('en-GB', {
            timeZone: timezone,
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hourCycle: 'h23'
        });

        let timestamp = target;

        for (let i = 0; i < 5; i++) {

            const parts = Object.fromEntries(
                formatter.formatToParts(
                    new Date(timestamp)
                ).map(part => [part.type, part.value])
            );

            const local = Date.UTC(
                Number(parts.year),
                Number(parts.month) - 1,
                Number(parts.day),
                Number(parts.hour),
                Number(parts.minute),
                Number(parts.second)
            );

            const correction = target - local;

            if (correction === 0) {
                return Math.floor(timestamp / 1000);
            }

            timestamp += correction;
        }

        throw new Error(
            'Unable to resolve station-local midnight.'
        );
    }

    function getRange(timezone) {

        const now = Math.floor(Date.now() / 1000);
        const selection = $('ws-rain-range').value;

        let from;
        let to = now;

        if (selection === 'today') {

            from = stationMidnight(
                stationDate(now, timezone),
                timezone
            );

        } else if (selection === 'custom') {

            const start = $('ws-rain-from').value;
            const end = $('ws-rain-to').value;

            if (!start || !end || end < start) {
                throw new Error('Select a valid date range.');
            }

            from = stationMidnight(start, timezone);

            to = Math.min(
                now,
                stationMidnight(nextDate(end), timezone)
            );

        } else {

            from = now - Number(selection);
        }

        if (!Number.isFinite(from)
            || to <= from
            || to - from > 366 * 86400) {

            throw new Error(
                'Select a valid range of up to 366 days.'
            );
        }

        return { from, to };
    }

    function formatTimestamp(timestamp, timezone) {

        return new Intl.DateTimeFormat('en-GB', {
            timeZone: timezone,
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23',
            timeZoneName: 'short'
        }).format(new Date(timestamp * 1000));
    }


    function drawChart(containerId, data, unit, rate = false) {

        const container = $(containerId);

        container.replaceChildren();

        const field = rate ? 'maximum_rate' : 'rainfall';

        const series = TYPES.map(type => ({
            ...type,
            points: data.series[type.key].points
        }));

        const count = series[0].points.length;

        const values = series.flatMap(type =>
            type.points.map(point =>
                convert(point[field], unit)
            )
        ).filter(value => value !== null);

        if (!count || !values.length) {
            container.textContent =
                'No recorded rainfall data for this period.';
            return;
        }

        const width = 1000;
        const height = 280;

        const margin = {
            left: 75,
            right: 24,
            top: 24,
            bottom: 48
        };

        const plotWidth =
            width - margin.left - margin.right;

        const plotHeight =
            height - margin.top - margin.bottom;

        const bottom = margin.top + plotHeight;

        const maximum = Math.max(...values);

        const target = maximum > 0
            ? maximum * 1.10
            : (unit === 'in' ? 0.02 : 0.5);

        const roughTick = target / 5;

        const magnitude = Math.pow(
            10,
            Math.floor(Math.log10(roughTick))
        );

        const tickSize = [1, 2, 2.5, 5, 10]
            .map(value => value * magnitude)
            .find(value => value >= roughTick);

        const tickCount = Math.ceil(target / tickSize);
        const ceiling = tickCount * tickSize;

        const axisDecimals = Math.min(
            8,
            Math.max(
                unit === 'in' ? 3 : 1,
                Math.ceil(-Math.log10(tickSize)) + 1
            )
        );

        const step = plotWidth / count;

        const x = index =>
            margin.left + (index + 0.5) * step;

        const y = value =>
            bottom - value / ceiling * plotHeight;

        const svg = svgElement('svg', {
            viewBox: `0 0 ${width} ${height}`,
            role: 'img',
            'aria-label': rate
                ? 'Rainfall intensity comparison'
                : 'Rainfall accumulation comparison'
        });

        function text(value, attributes) {

            const element = svgElement('text', {
                fill: 'currentColor',
                'font-size': 12,
                ...attributes
            });

            element.textContent = value;

            svg.appendChild(element);
        }

        for (let i = 0; i <= tickCount; i++) {

            const value = tickSize * i;
            const py = y(value);

            svg.appendChild(svgElement('line', {
                x1: margin.left,
                x2: width - margin.right,
                y1: py,
                y2: py,
                stroke: 'currentColor',
                opacity: 0.15
            }));

            text(
                String(Number(value.toFixed(axisDecimals))),
                {
                    x: margin.left - 10,
                    y: py + 4,
                    'text-anchor': 'end'
                }
            );
        }

        text(unit + (rate ? '/h' : ''), {
            x: margin.left,
            y: 14
        });

        const labelFormatter = new Intl.DateTimeFormat(
            'en-GB',
            {
                timeZone: data.timezone,
                day: '2-digit',
                month: 'short',
                ...(data.resolution === 3600
                    ? {
                        hour: '2-digit',
                        minute: '2-digit',
                        hourCycle: 'h23'
                    }
                    : {})
            }
        );

        const labelCount = Math.min(count, 7);

        const labelIndices = Array.from(
            { length: labelCount },
            (_, index) => labelCount === 1
                ? 0
                : Math.round(
                    index * (count - 1) / (labelCount - 1)
                )
        );

        for (const i of labelIndices) {

            const point = series[0].points[i];

            text(
                labelFormatter.format(
                    new Date(point.timestamp * 1000)
                ),
                {
                    x: x(i),
                    y: bottom + 24,
                    'text-anchor': 'middle',
                    'font-size': 11
                }
            );
        }

        series.forEach((type, typeIndex) => {

            let segment = [];

            function flushSegment() {

                if (segment.length > 1) {

                    svg.appendChild(svgElement('polyline', {
                        points: segment.join(' '),
                        fill: 'none',
                        stroke: type.colour,
                        'stroke-width': 2
                    }));

                }

                segment = [];
            }

            type.points.forEach((point, index) => {

                const value = convert(point[field], unit);

                if (value === null) {

                    if (rate) flushSegment();

                    return;
                }

                const px = x(index);
                const py = y(value);

                if (rate) {

                    segment.push(`${px},${py}`);

                    svg.appendChild(svgElement('circle', {
                        cx: px,
                        cy: py,
                        r: count > 100 ? 1.5 : 3,
                        fill: type.colour
                    }));

                } else {

                    const barWidth = Math.min(
                        24,
                        step * 0.36
                    );

                    const bx = typeIndex === 0
                        ? px - barWidth - step * 0.03
                        : px + step * 0.03;

                    svg.appendChild(svgElement('rect', {
                        x: bx,
                        y: value === 0 ? bottom - 2 : py,
                        width: barWidth,
                        height: Math.max(2, bottom - py),
                        fill: type.colour,
                        opacity: point.complete ? 1 : 0.45,
                        stroke: point.complete
                            ? 'none'
                            : 'currentColor',
                        'stroke-dasharray': '3 2',
                        rx: 1
                    }));
                }
            });

            if (rate) flushSegment();
        });

        const crosshair = svgElement('line', {
            y1: margin.top,
            y2: bottom,
            stroke: 'currentColor',
            'stroke-dasharray': '4 4',
            visibility: 'hidden',
            opacity: 0.6
        });

        svg.appendChild(crosshair);

        const tooltip = document.createElement('div');

        tooltip.className = 'ws-rain-tooltip';
        tooltip.hidden = true;

        const overlay = svgElement('rect', {
            x: margin.left,
            y: margin.top,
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

            const index = Math.max(
                0,
                Math.min(
                    count - 1,
                    Math.floor(
                        (position.x - margin.left) / step
                    )
                )
            );

            const px = x(index);

            crosshair.setAttribute('x1', px);
            crosshair.setAttribute('x2', px);
            crosshair.setAttribute(
                'visibility',
                'visible'
            );

            const lines = [
                formatTimestamp(
                    series[0].points[index].timestamp,
                    data.timezone
                )
            ];

            series.forEach(type => {

                const point = type.points[index];

                lines.push(
                    type.label + ': '
                    + format(point[field], unit, rate)
                );

                if (rate) {

                    lines.push(
                        'Rate samples: '
                        + point.rate_samples
                    );

                } else {

                    lines.push(
                        'Coverage: '
                        + point.coverage_percent
                        + '%'
                        + (point.complete
                            ? ''
                            : ' — incomplete')
                    );
                }
            });

            tooltip.textContent = lines.join('\n');
            tooltip.hidden = false;

            const panel = container.parentElement;
            const rect = panel.getBoundingClientRect();

            tooltip.style.left = Math.max(
                8,
                Math.min(
                    event.clientX - rect.left + 12,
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

            crosshair.setAttribute(
                'visibility',
                'hidden'
            );
        });

        svg.appendChild(overlay);
        container.appendChild(svg);
        container.appendChild(tooltip);
    }


    function updateStatistics(data, unit) {

        const warnings = [];

        TYPES.forEach(type => {

            const series = data.series[type.key];

            const rates = series.points
                .map(point => point.maximum_rate)
                .filter(value => value !== null);

            const maximum = rates.length
                ? Math.max(...rates)
                : null;

            const covered = series.points.reduce(
                (sum, point) => sum + point.covered_seconds,
                0
            );

            const coverage = Math.min(
                100,
                covered / (data.to - data.from) * 100
            );

            $('ws-rain-' + type.key + '-total').textContent =
                format(series.known_total, unit);

            $('ws-rain-' + type.key + '-rate').textContent =
                format(maximum, unit, true);

            $('ws-rain-' + type.key + '-coverage').textContent =
                coverage.toFixed(1) + '% requested range covered';

            if (series.unallocated_rainfall > 0) {

                warnings.push(
                    type.label + ': '
                    + format(series.unallocated_rainfall, unit)
                    + ' could not be allocated to a period.'
                );
            }

            if (series.points.some(
                point => point.uncertain_intervals > 0
            )) {

                warnings.push(
                    type.label
                    + ': uncertain recording intervals detected.'
                );
            }

            const missingSeconds = Math.max(
                0,
                data.to - data.from - covered
            );

            const now = Math.floor(Date.now() / 1000);

            const currentRange =
                Math.abs(now - data.to) <= 300;

            const pendingSeconds = currentRange
                ? data.to % 300
                : 0;

            if (missingSeconds > pendingSeconds) {

                warnings.push(
                    type.label
                    + ': accumulation covers only part of the requested range.'
                );

            } else if (missingSeconds > 0) {

                warnings.push(
                    type.label
                    + ': current recording interval in progress.'
                );
            }
        });

        const resolution = data.resolution === 3600
            ? 'Hourly aggregation (UTC-aligned)'
            : 'Station-local daily aggregation';

        $('ws-rain-information').textContent = [
            resolution,
            'Station timezone: ' + data.timezone,
            'Rainfall totals represent known accumulation.',
            'Maximum rates are based on recorded observations.',
            ...warnings
        ].join(' · ');
    }

    async function loadRainfall() {

        const currentRequest = ++requestId;
        const button = $('ws-rain-load');
        const status = $('ws-rain-status');

        button.disabled = true;

        status.textContent = 'Loading rainfall history...';

        $('ws-rain-accumulation-chart').replaceChildren();
        $('ws-rain-intensity-chart').replaceChildren();
        $('ws-rain-information').textContent = '';

        TYPES.forEach(type => {

            ['total', 'rate', 'coverage'].forEach(field => {

                $('ws-rain-' + type.key + '-' + field)
                    .textContent = '--';
            });
        });

        try {

            const configuration = await api('configuration');

            if (currentRequest !== requestId) return;

            const timezone =
                configuration.station_timezone || 'UTC';

            const unit =
                configuration.units?.rain === 'in'
                    ? 'in'
                    : 'mm';

            const today = stationDate(
                Math.floor(Date.now() / 1000),
                timezone
            );

            if (!$('ws-rain-from').value) {
                $('ws-rain-from').value = today;
            }

            if (!$('ws-rain-to').value) {
                $('ws-rain-to').value = today;
            }

            const range = getRange(timezone);

            const query = new URLSearchParams({
                from: String(range.from),
                to: String(range.to),
                resolution: $('ws-rain-resolution').value
            });

            const data = await api(
                'rainfall/history?' + query.toString()
            );

            if (currentRequest !== requestId) return;

            updateStatistics(data, unit);

            drawChart(
                'ws-rain-accumulation-chart',
                data,
                unit
            );

            drawChart(
                'ws-rain-intensity-chart',
                data,
                unit,
                true
            );

            status.textContent =
                formatTimestamp(data.from, data.timezone)
                + ' — '
                + formatTimestamp(data.to, data.timezone);

        } catch (error) {

            if (currentRequest !== requestId) return;

            status.textContent =
                'Unable to load rainfall history: '
                + error.message;

            console.error(
                'WeatherStation rainfall:',
                error
            );

        } finally {

            if (currentRequest === requestId) {
                button.disabled = false;
            }
        }
    }

    function init() {

        if (!$('ws-rainfall-history')) return;

        $('ws-rain-load').addEventListener(
            'click',
            loadRainfall
        );

        $('ws-rain-resolution').addEventListener(
            'change',
            loadRainfall
        );

        $('ws-rain-range').addEventListener('change', () => {

            const custom =
                $('ws-rain-range').value === 'custom';

            $('ws-rain-custom').hidden = !custom;

            if (!custom) {
                loadRainfall();
            }
        });

        const navigation = document.querySelector(
            '[data-ws-target="rainfall"]'
        );

        if (navigation) {

            navigation.addEventListener(
                'click',
                loadRainfall
            );
        }
    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            init
        );

    } else {

        init();
    }



})();
