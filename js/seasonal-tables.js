(function () {
    'use strict';

    const {
        element,
        valid,
        format,
        measurement,
        formatMonth,
        createNode
    } = window.WeatherStationReports;

    function appendCell(row, value, header = false) {

        const cell = createNode(
            header ? 'th' : 'td'
        );

        if (header) {
            cell.scope = 'row';
        }

        cell.textContent = value;

        row.append(cell);

        return cell;
    }

    function monthStatus(month) {

        if (month.future) {
            return ['Future', 'future'];
        }

        if (!month.coverage?.observations) {
            return ['No data', 'missing'];
        }

        if (!month.period_finished) {
            return ['In progress', 'current'];
        }

        if (month.coverage.complete) {
            return ['Complete', 'complete'];
        }

        return ['Partial', 'partial'];
    }

    function coverageText(month) {

        if (
            month.future ||
            !valid(month.coverage?.percent)
        ) {
            return '—';
        }

        return format(
            month.coverage.percent,
            2
        ) + '%';
    }

    function frostText(month) {

        if (
            month.future ||
            !month.frost ||
            !month.coverage?.observations
        ) {
            return '—';
        }

        const frost = month.frost;

        return String(frost.observed_days) +
            (frost.unknown_days > 0
                ? ' (' + frost.unknown_days + ' unknown)'
                : '');
    }

    function createMonthCell(row, month) {

        const cell = createNode('th');

        cell.scope = 'row';

        if (month.future) {

            cell.textContent =
                formatMonth(month.month);

        } else {

            const button = createNode(
                'button',
                'ws-monthly-date-link',
                formatMonth(month.month)
            );

            button.type = 'button';

            button.setAttribute(
                'aria-label',
                'Open monthly report for ' +
                formatMonth(month.month)
            );

            button.addEventListener('click', () => {

                window.WeatherStationReportNavigation
                    .selectReport('monthly', {
                        month: month.month
                    });

                element('ws-report-tab-monthly')
                    .focus();
            });

            cell.append(button);
        }

        row.append(cell);
    }

    function renderMonthlyBreakdown(report, prefix = 'ws-seasonal') {

        const target = element(
            prefix + '-months'
        );

        target.replaceChildren();

        report.monthly_breakdown.forEach(month => {

            const row = createNode('tr');

            const m = month.measurements || {};

            createMonthCell(row, month);

            const values = [
                measurement(
                    m.outdoor_temp?.minimum,
                    'C'
                ),

                measurement(
                    m.outdoor_temp?.average,
                    'C'
                ),

                measurement(
                    m.outdoor_temp?.maximum,
                    'C'
                ),

                measurement(
                    m.outdoor_humidity?.average,
                    '%'
                ),

                measurement(
                    m.wind_speed?.average,
                    'm/s'
                ),

                measurement(
                    m.wind_gust?.maximum,
                    'm/s'
                ),

                measurement(
                    month.rainfall?.traditional?.total,
                    'mm'
                ),

                measurement(
                    month.rainfall?.piezo?.total,
                    'mm'
                ),

                measurement(
                    month.solar_irradiation?.estimated_wh_m2,
                    'Wh/m²'
                ),

                frostText(month),

                coverageText(month)
            ];

            values.forEach(value => {
                appendCell(row, value);
            });

            const [label, status] =
                monthStatus(month);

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
        });
    }

    window.WeatherStationSeasonalTables = Object.freeze({
        renderMonthlyBreakdown
    });

})();
