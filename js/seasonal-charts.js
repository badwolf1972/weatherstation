(function () {
    'use strict';

    const {
        element,
        valid,
        measurement,
        formatMonth,
        getPreferences
    } = window.WeatherStationReports;

    const {
        svgNode,
        temperature,
        rainfall,
        emptyChart,
        createLegend,
        createChart
    } = window.WeatherStationChartHelpers;

    const colours = {
        minimum: 'var(--ws-monthly-temp-min)',
        average: 'var(--ws-monthly-temp-avg)',
        maximum: 'var(--ws-monthly-temp-max)',
        traditional: 'var(--ws-monthly-rain-traditional)',
        piezo: 'var(--ws-monthly-rain-piezo)'
    };

    function monthLabel(month, includeYear = true) {

        return new Intl.DateTimeFormat(
            'en-GB',
            {
                month: 'short',
                ...(includeYear ? {year: 'numeric'} : {}),
                timeZone: 'UTC'
            }
        ).format(
            new Date(month + '-01T12:00:00Z')
        );
    }

    function renderTemperature(report, prefix = 'ws-seasonal') {

        const target = element(
            prefix + '-temperature-chart'
        );

        const months = report.monthly_breakdown;

        const definitions = [
            ['minimum', 'Minimum'],
            ['average', 'Average'],
            ['maximum', 'Maximum']
        ];

        const values = months.flatMap(month => {

            const data =
                month.measurements?.outdoor_temp;

            return definitions.map(([key]) =>
                temperature(data?.[key])
            );
        }).filter(value => value !== null);

        if (!values.length) {

            emptyChart(
                target,
                prefix === 'ws-annual'
                    ? 'No recorded temperatures for this year.'
                    : 'No recorded temperatures for this season.'
            );

            return;
        }

        const low = Math.min(...values);
        const high = Math.max(...values);

        const padding = Math.max(
            (high - low) * 0.15,
            1
        );

        const minimum = Math.floor(low - padding);
        const maximum = Math.ceil(high + padding);

        const unit =
            getPreferences().units.temperature === 'F'
                ? '°F'
                : '°C';

        const chart = createChart(
            target,
            months.map(month => month.month),
            minimum,
            maximum,
            unit,
            1,
            'Monthly outdoor temperatures',
            month => monthLabel(month, prefix !== 'ws-annual'),
            'Calendar month'
        );

        definitions.forEach(([key, label]) => {

            let previous = null;

            months.forEach((month, index) => {

                const data =
                    month.measurements?.outdoor_temp;

                const value =
                    temperature(data?.[key]);

                if (value === null) {

                    previous = null;
                    return;
                }

                const x = chart.x(index);
                const y = chart.y(value);

                const partial =
                    !month.coverage?.complete ||
                    data.coverage_percent < 100;

                if (previous !== null) {

                    const line = svgNode('line', {
                        x1: previous.x,
                        y1: previous.y,
                        x2: x,
                        y2: y,
                        stroke: colours[key],
                        'stroke-width': 2.5
                    });

                    if (partial || previous.partial) {

                        line.setAttribute(
                            'stroke-dasharray',
                            '6 4'
                        );

                        line.setAttribute(
                            'opacity',
                            '0.55'
                        );
                    }

                    chart.svg.append(line);
                }

                const point = svgNode('circle', {
                    cx: x,
                    cy: y,
                    r: 5,
                    fill: colours[key],
                    opacity: partial ? 0.55 : 1
                });

                point.append(
                    svgNode(
                        'title',
                        {},
                        formatMonth(month.month) +
                        ' · ' + label + ': ' +
                        measurement(data[key], 'C') +
                        (partial
                            ? ' · Partial record'
                            : '')
                    )
                );

                chart.svg.append(point);

                previous = {x, y, partial};
            });
        });

        createLegend(
            target,
            definitions.map(([key, label]) =>
                [label, colours[key]]
            )
        );
    }

    function renderRainfall(report, prefix = 'ws-seasonal') {

        const target = element(
            prefix + '-rainfall-chart'
        );

        const months = report.monthly_breakdown;

        const definitions = [
            ['traditional', 'Traditional rainfall'],
            ['piezo', 'Piezoelectric rainfall']
        ];

        const values = months.flatMap(month =>
            definitions.map(([key]) =>
                rainfall(month.rainfall?.[key]?.total)
            )
        ).filter(value => value !== null);

        if (!values.length) {

            emptyChart(
                target,
                prefix === 'ws-annual'
                    ? 'No recorded rainfall for this year.'
                    : 'No recorded rainfall for this season.'
            );

            return;
        }

        const inches =
            getPreferences().units.rain === 'in';

        const unit = inches ? 'in' : 'mm';

        const high = Math.max(...values, 0);

        const desiredMaximum = Math.max(
            high * 1.15,
            inches ? 0.05 : 1
        );

        const rawStep = desiredMaximum / 5;

        const magnitude = Math.pow(
            10,
            Math.floor(Math.log10(rawStep))
        );

        const normalisedStep =
            rawStep / magnitude;

        const niceStep =
            [1, 2, 2.5, 3, 5, 10].find(
                step => step >= normalisedStep
            ) || 10;

        const interval = niceStep * magnitude;
        const maximum = interval * 5;

        const decimals = inches
            ? 3
            : (
                niceStep === 2.5 && magnitude < 1
                    ? 2
                    : 1
            );

        const chart = createChart(
            target,
            months.map(month => month.month),
            0,
            maximum,
            unit,
            decimals,
            'Monthly rainfall comparison',
            month => monthLabel(month, prefix !== 'ws-annual'),
            'Calendar month'
        );

        const barWidth = Math.min(
            chart.step * 0.28,
            75
        );

        const gap = 6;
        const baseline = chart.y(0);

        months.forEach((month, index) => {

            definitions.forEach(
                ([key, label], seriesIndex) => {

                    const data =
                        month.rainfall?.[key];

                    const value =
                        rainfall(data?.total);

                    if (value === null) {
                        return;
                    }

                    const x =
                        chart.x(index) +
                        (seriesIndex === 0
                            ? -barWidth - gap / 2
                            : gap / 2);

                    const height = Math.max(
                        baseline - chart.y(value),
                        2
                    );

                    const partial = !data.complete;

                    const bar = svgNode('rect', {
                        x,
                        y: baseline - height,
                        width: barWidth,
                        height,
                        rx: 2,
                        fill: colours[key],
                        opacity: partial ? 0.55 : 1
                    });

                    if (partial) {

                        bar.setAttribute(
                            'stroke',
                            colours[key]
                        );

                        bar.setAttribute(
                            'stroke-dasharray',
                            '4 3'
                        );
                    }

                    bar.append(
                        svgNode(
                            'title',
                            {},
                            formatMonth(month.month) +
                            ' · ' + label + ': ' +
                            measurement(data.total, 'mm') +
                            (partial
                                ? ' · Partial record'
                                : '')
                        )
                    );

                    chart.svg.append(bar);
                }
            );
        });

        createLegend(
            target,
            definitions.map(([key, label]) =>
                [label, colours[key]]
            )
        );
    }

    window.WeatherStationSeasonalCharts = Object.freeze({
        renderTemperature,
        renderRainfall
    });

})();
