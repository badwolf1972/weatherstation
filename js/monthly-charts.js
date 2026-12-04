(function () {
    'use strict';

    const {
        element,
        valid,
        measurement,
        formatDate,
        createNode,
        getPreferences,
        shiftDate
    } = window.WeatherStationReports;

    const NS = 'http://www.w3.org/2000/svg';

    function svgNode(tag, attributes = {}, text = null) {

        const node = document.createElementNS(NS, tag);

        Object.entries(attributes).forEach(([key, value]) => {
            node.setAttribute(key, String(value));
        });

        if (text !== null) {
            node.textContent = text;
        }

        return node;
    }

    function calendarDays(report) {

        const days = [];

        let date = report.start_date;

        while (date < report.end_date_exclusive) {

            days.push(date);

            date = shiftDate(date, 1);
        }

        return days;
    }

    function temperature(value) {

        if (!valid(value)) {
            return null;
        }

        return getPreferences().units.temperature === 'F'
            ? Number(value) * 9 / 5 + 32
            : Number(value);
    }

    function rainfall(value) {

        if (!valid(value)) {
            return null;
        }

        return getPreferences().units.rain === 'in'
            ? Number(value) / 25.4
            : Number(value);
    }

    function emptyChart(target, message) {

        target.replaceChildren(
            createNode(
                'p',
                'ws-monthly-chart-empty',
                message
            )
        );
    }

    function createLegend(target, entries) {

        const legend = createNode(
            'div',
            'ws-monthly-chart-legend'
        );

        entries.forEach(([label, colour]) => {

            const item = createNode(
                'span',
                'ws-monthly-legend-item'
            );

            const swatch = createNode(
                'span',
                'ws-monthly-legend-swatch'
            );

            swatch.style.backgroundColor = colour;

            item.append(
                swatch,
                createNode('span', '', label)
            );

            legend.append(item);
        });

        target.append(legend);
    }

    function createChart(
        target,
        days,
        minimum,
        maximum,
        unit,
        decimals,
        description,
        labelFormatter = date => String(Number(date.slice(-2))),
        axisTitle = 'Day of month'
    ) {

        const width = 1000;
        const height = 300;

        const left = 75;
        const right = 24;
        const top = 28;
        const bottom = 48;

        const plotWidth = width - left - right;
        const plotHeight = height - top - bottom;

        const step = plotWidth / days.length;

        const x = index =>
            left + step * (index + 0.5);

        const y = value =>
            top + (
                (maximum - value) /
                (maximum - minimum)
            ) * plotHeight;

        const svg = svgNode('svg', {
            viewBox: `0 0 ${width} ${height}`,
            role: 'img',
            'aria-label': description
        });

        svg.append(
            svgNode('title', {}, description)
        );

        for (let i = 0; i <= 5; i++) {

            const value =
                minimum +
                (maximum - minimum) * i / 5;

            const position = y(value);

            svg.append(

                svgNode('line', {
                    x1: left,
                    x2: width - right,
                    y1: position,
                    y2: position,
                    class: 'ws-monthly-gridline'
                }),

                svgNode('text', {
                    x: left - 12,
                    y: position + 4,
                    'text-anchor': 'end',
                    class: 'ws-monthly-axis-label'
                }, value.toFixed(decimals))
            );
        }

        svg.append(
            svgNode('text', {
                x: left,
                y: 15,
                class: 'ws-monthly-axis-label'
            }, unit)
        );

        days.forEach((date, index) => {

            svg.append(
                svgNode('text', {
                    x: x(index),
                    y: height - bottom + 22,
                    'text-anchor': 'middle',
                    class: 'ws-monthly-axis-label'
                }, labelFormatter(date))
            );
        });

        svg.append(
            svgNode('text', {
                x: left + plotWidth / 2,
                y: height - 5,
                'text-anchor': 'middle',
                class: 'ws-monthly-axis-label'
            }, axisTitle)
        );

        target.replaceChildren(svg);

        return {
            svg,
            x,
            y,
            step
        };
    }

    function renderTemperature(report) {

        const target = element(
            'ws-monthly-temperature-chart'
        );

        const days = calendarDays(report);

        const records = new Map(
            report.daily_breakdown.map(
                day => [day.date, day]
            )
        );

        const series = [
            {
                key: 'minimum',
                label: 'Minimum',
                colour: 'var(--ws-monthly-temp-min)'
            },
            {
                key: 'average',
                label: 'Average',
                colour: 'var(--ws-monthly-temp-avg)'
            },
            {
                key: 'maximum',
                label: 'Maximum',
                colour: 'var(--ws-monthly-temp-max)'
            }
        ];

        const values = [];

        series.forEach(item => {

            days.forEach(date => {

                const day = records.get(date);

                const value = temperature(
                    day?.temperature?.[item.key]
                );

                if (value !== null) {
                    values.push(value);
                }
            });
        });

        if (!values.length) {

            emptyChart(
                target,
                'No recorded temperature data for this month.'
            );

            return;
        }

        const low = Math.min(...values);
        const high = Math.max(...values);

        const padding = Math.max(
            (high - low) * 0.12,
            0.5
        );

        const minimum = Math.floor(low - padding);
        const maximum = Math.ceil(high + padding);

        const unit =
            getPreferences().units.temperature === 'F'
                ? '°F'
                : '°C';

        const chart = createChart(
            target,
            days,
            minimum,
            maximum,
            unit,
            1,
            'Daily minimum, average and maximum temperatures'
        );

        series.forEach(item => {

            let segment = [];

            function drawSegment() {

                if (segment.length > 1) {

                    chart.svg.append(
                        svgNode('polyline', {
                            points: segment.join(' '),
                            fill: 'none',
                            stroke: item.colour,
                            'stroke-width': 2.5,
                            'stroke-linejoin': 'round',
                            'stroke-linecap': 'round'
                        })
                    );
                }

                segment = [];
            }

            days.forEach((date, index) => {

                const day = records.get(date);

                const raw =
                    day?.temperature?.[item.key];

                const value = temperature(raw);

                if (value === null) {

                    drawSegment();

                    return;
                }

                const px = chart.x(index);
                const py = chart.y(value);

                segment.push(`${px},${py}`);

                const point = svgNode('circle', {
                    cx: px,
                    cy: py,
                    r: 4,
                    fill: item.colour,
                    opacity:
                        day.coverage.complete ? 1 : 0.65
                });

                point.append(
                    svgNode(
                        'title',
                        {},
                        formatDate(date) + '\n' +
                        item.label + ': ' +
                        measurement(raw, 'C') + '\n' +
                        (
                            day.coverage.complete
                                ? 'Complete record'
                                : 'Partial record'
                        )
                    )
                );

                chart.svg.append(point);
            });

            drawSegment();
        });

        createLegend(
            target,
            series.map(item => [
                item.label,
                item.colour
            ])
        );
    }

    function renderRainfall(report) {

        const target = element(
            'ws-monthly-rainfall-chart'
        );

        const days = calendarDays(report);

        const series = [
            {
                key: 'traditional',
                label: 'Traditional',
                colour: 'var(--ws-monthly-rain-traditional)'
            },
            {
                key: 'piezo',
                label: 'Piezoelectric',
                colour: 'var(--ws-monthly-rain-piezo)'
            }
        ];

        const values = [];

        series.forEach(item => {

            item.records = new Map(
                report.rainfall[item.key]
                    .daily_breakdown.map(
                        day => [day.date, day]
                    )
            );

            item.records.forEach(day => {

                const value = rainfall(day.rainfall);

                if (value !== null) {
                    values.push(value);
                }
            });
        });

        if (!values.length) {

            emptyChart(
                target,
                'No known rainfall accumulation for this month.'
            );

            return;
        }

        const inches =
            getPreferences().units.rain === 'in';

        const unit = inches ? 'in' : 'mm';

        const high = Math.max(...values);

        const desiredMaximum = Math.max(
            high * 1.15,
            inches ? 0.05 : 1
        );

        const rawStep = desiredMaximum / 5;

        const magnitude = Math.pow(
            10,
            Math.floor(Math.log10(rawStep))
        );

        const normalisedStep = rawStep / magnitude;

        const niceStep = [1, 2, 2.5, 3, 5, 10].find(
            step => step >= normalisedStep
        ) || 10;

        const interval = niceStep * magnitude;

        const maximum = interval * 5;

        const decimals = inches ? 3 : (niceStep === 2.5 && magnitude < 1 ? 2 : 1);

        const chart = createChart(
            target,
            days,
            0,
            maximum,
            unit,
            decimals,
            'Daily traditional and piezoelectric rainfall comparison'
        );

        const barWidth = chart.step * 0.32;

        days.forEach((date, index) => {

            series.forEach((item, seriesIndex) => {

                const day = item.records.get(date);

                const value = rainfall(day?.rainfall);

                if (value === null) {
                    return;
                }

                const height = Math.max(
                    chart.y(0) - chart.y(value),
                    2
                );

                const bar = svgNode('rect', {
                    x: chart.x(index) +
                        (seriesIndex === 0
                            ? -barWidth - 1
                            : 1),
                    y: chart.y(0) - height,
                    width: barWidth,
                    height: height,
                    rx: 1,
                    fill: item.colour,
                    stroke: item.colour,
                    'stroke-dasharray':
                        day.complete ? 'none' : '3 2',
                    opacity:
                        day.complete ? 1 : 0.55
                });

                bar.append(
                    svgNode(
                        'title',
                        {},
                        formatDate(date) + '\n' +
                        item.label + ': ' +
                        measurement(day.rainfall, 'mm') +
                        '\nCoverage: ' +
                        day.coverage_percent + '%\n' +
                        (
                            day.complete
                                ? 'Complete record'
                                : 'Partial record'
                        )
                    )
                );

                chart.svg.append(bar);
            });
        });

        createLegend(
            target,
            series.map(item => [
                item.label,
                item.colour
            ])
        );
    }

    window.WeatherStationChartHelpers = Object.freeze({
        svgNode,
        temperature,
        rainfall,
        emptyChart,
        createLegend,
        createChart
    });

    window.WeatherStationMonthlyCharts = Object.freeze({
        renderTemperature,
        renderRainfall
    });

})();
