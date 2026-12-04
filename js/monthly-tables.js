(function () {
    'use strict';

    const {
        metrics,
        element,
        valid,
        format,
        measurement,
        formatDate,
        formatDateTime,
        shiftDate,
        createNode
    } = window.WeatherStationReports;

    function appendCell(row, value, header = false) {

        const cell = createNode(
            header ? 'th' : 'td',
            '',
            value
        );

        if (header) {
            cell.scope = 'row';
        }

        row.append(cell);

        return cell;
    }

    function dayStatus(day) {

        if (!day) {
            return ['Future', 'future'];
        }

        if (day.coverage.observations === 0) {
            return ['Missing', 'missing'];
        }

        if (!day.day_finished) {
            return ['In progress', 'current'];
        }

        if (day.coverage.complete) {
            return ['Complete', 'complete'];
        }

        return ['Partial', 'partial'];
    }

    function frostStatus(day) {

        if (!day) {
            return '—';
        }

        if (day.frost.observed === true) {
            return 'Observed';
        }

        if (day.frost.observed === false) {
            return 'None';
        }

        return 'Unknown';
    }

    function coverageText(day) {

        if (!day) {
            return '—';
        }

        return valid(day.coverage.percent)
            ? format(day.coverage.percent, 2) + '%'
            : '—';
    }

    function createDateCell(row, date, day) {

        const cell = createNode('th');

        cell.scope = 'row';

        if (!day) {

            cell.textContent = formatDate(date);

        } else {

            const button = createNode(
                'button',
                'ws-monthly-date-link',
                formatDate(date)
            );

            button.type = 'button';

            button.title =
                'Open daily weather report for ' +
                formatDate(date);

            button.addEventListener('click', () => {

                window.WeatherStationReportNavigation
                    .selectReport('daily', { date });

                element('ws-report-tab-daily').focus();
            });

            cell.append(button);
        }

        row.append(cell);
    }

    function renderDailyBreakdown(report) {

        const target = element('ws-monthly-days');

        target.replaceChildren();

        const records = new Map(
            report.daily_breakdown.map(
                day => [day.date, day]
            )
        );

        const traditional = new Map(
            report.rainfall.traditional
                .daily_breakdown.map(
                    day => [day.date, day]
                )
        );

        const piezo = new Map(
            report.rainfall.piezo
                .daily_breakdown.map(
                    day => [day.date, day]
                )
        );

        let date = report.start_date;

        while (date < report.end_date_exclusive) {

            const day = records.get(date);

            const row = createNode('tr');

            createDateCell(row, date, day);

            const values = [

                measurement(
                    day?.temperature?.minimum,
                    'C'
                ),

                measurement(
                    day?.temperature?.average,
                    'C'
                ),

                measurement(
                    day?.temperature?.maximum,
                    'C'
                ),

                measurement(
                    day?.humidity?.average,
                    '%'
                ),

                measurement(
                    day?.wind_speed?.average,
                    'm/s'
                ),

                measurement(
                    day?.wind_gust?.maximum,
                    'm/s'
                ),

                measurement(
                    traditional.get(date)?.rainfall,
                    'mm'
                ),

                measurement(
                    piezo.get(date)?.rainfall,
                    'mm'
                ),

                measurement(
                    day?.solar_irradiation?.estimated_wh_m2,
                    'Wh/m²'
                ),

                frostStatus(day),

                coverageText(day)
            ];

            values.forEach(value => {
                appendCell(row, value);
            });

            const [label, status] = dayStatus(day);

            const statusCell = createNode('td');

            statusCell.append(
                createNode(
                    'span',
                    'ws-monthly-day-status ' +
                    'ws-monthly-status-' + status,
                    label
                )
            );

            row.append(statusCell);

            target.append(row);

            date = shiftDate(date, 1);
        }
    }

    function renderMeasurements(
        report,
        targetId = 'ws-monthly-measurements'
    ) {

        const target = element(targetId);

        target.replaceChildren();

        Object.entries(metrics).forEach(
            ([key, label]) => {

                const data = report.measurements[key];

                if (!data) {
                    return;
                }

                const row = createNode('tr');

                appendCell(row, label, true);

                const values = [

                    measurement(
                        data.minimum,
                        data.unit
                    ),

                    formatDateTime(
                        data.minimum_time
                    ),

                    measurement(
                        data.average,
                        data.unit
                    ),

                    measurement(
                        data.maximum,
                        data.unit
                    ),

                    formatDateTime(
                        data.maximum_time
                    ),

                    String(data.samples),

                    valid(data.coverage_percent)
                        ? format(
                            data.coverage_percent,
                            2
                        ) + '%'
                        : '—'
                ];

                values.forEach(value => {
                    appendCell(row, value);
                });

                target.append(row);
            }
        );
    }

    window.WeatherStationMonthlyTables = Object.freeze({
        renderDailyBreakdown,
        renderMeasurements
    });

})();
