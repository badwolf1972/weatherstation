(function () {
    'use strict';

    const {
        metrics,
        element,
        setText,
        valid,
        format,
        measurement,
        stationDate,
        formatDateTime,
        formatDate,
        formatMonth,
        shiftMonth,
        compass,
        api,
        loadPreferences,
        createNode,
        createCard,
        setTimezone
    } = window.WeatherStationReports;

    let requestId = 0;
    let initialised = false;

    function currentMonth() {
        return stationDate().slice(0, 7);
    }

    function updateMonthControls() {

        const input = element('ws-monthly-month');

        input.max = currentMonth();

        element('ws-monthly-next').disabled =
            !input.value || input.value >= input.max;
    }

    function renderCoverage(report) {

        const coverage = report.coverage;

        const percentage = report.period_finished
            ? coverage.percent
            : coverage.elapsed_percent;

        setText(
            'ws-monthly-coverage-value',
            format(percentage, 2) + '% ' +
            (report.period_finished
                ? 'of full month'
                : 'of elapsed month')
        );

        element('ws-monthly-coverage-bar').value =
            percentage || 0;

        setText(
            'ws-monthly-coverage-detail',
            `${coverage.observations} of ` +
            `${coverage.expected} monthly observations · ` +
            `${format(coverage.percent, 2)}% of full month · ` +
            `${coverage.complete_days} complete days · ` +
            `${coverage.partial_days} partial days · ` +
            `${coverage.missing_days} missing days · ` +
            `${coverage.future_days} future days`
        );

        let status;

        if (coverage.observations === 0) {
            status = 'No recorded observations';
        } else if (!report.period_finished) {
            status = 'Month in progress';
        } else if (coverage.complete) {
            status = 'Complete month';
        } else {
            status = 'Incomplete month';
        }

        setText('ws-monthly-period-status', status);

        const warning = element(
            'ws-monthly-coverage-warning'
        );

        let message = '';

        if (coverage.observations === 0) {

            message =
                'No weather observations are available ' +
                'for this month.';

        } else if (
            report.period_finished &&
            !coverage.complete
        ) {

            message =
                'This report covers only part of the month. ' +
                'Recorded averages, extremes and totals may ' +
                'not represent the entire month.';

        } else if (
            !report.period_finished &&
            coverage.elapsed_percent < 100
        ) {

            message =
                'Some elapsed observations are missing. ' +
                'The latest scheduled observation may ' +
                'still be awaiting collection.';
        }

        warning.textContent = message;
        warning.hidden = !message;
    }

    function renderReport(report) {

        setTimezone(report.timezone);

        renderCoverage(report);
        window.WeatherStationPeriodCards
            .renderSummary(report, 'ws-monthly');
        window.WeatherStationPeriodCards
            .renderRainfall(
                report,
                'ws-monthly',
                'month',
                'monthly'
            );
        window.WeatherStationPeriodCards
            .renderEvents(report, 'ws-monthly');

        window.WeatherStationMonthlyCharts
            .renderTemperature(report);

        window.WeatherStationMonthlyCharts
            .renderRainfall(report);

        window.WeatherStationMonthlyTables
            .renderDailyBreakdown(report);

        window.WeatherStationMonthlyTables
            .renderMeasurements(report);

        setText(
            'ws-monthly-timezone',
            'Station timezone: ' + report.timezone +
            ' · Calendar days: ' +
            report.coverage.total_days +
            ' · Period length: ' +
            format(report.duration_seconds / 3600, 1) +
            ' hours. Measurement coverage refers to ' +
            'the full reporting month.'
        );

        element('ws-monthly-content').hidden = false;
    }

    async function loadReport(useCurrentMonth = false) {

        const currentRequest = ++requestId;
        const input = element('ws-monthly-month');

        setText(
            'ws-monthly-status',
            'Loading monthly weather report…'
        );

        element('ws-monthly-content').hidden = true;

        try {

            await loadPreferences();

            if (currentRequest !== requestId) {
                return;
            }

            const month = currentMonth();

            input.max = month;

            if (useCurrentMonth || !input.value) {
                input.value = month;
            }

            if (
                !/^\d{4}-\d{2}$/.test(input.value) ||
                input.value > month
            ) {
                throw new Error(
                    'Please select a valid current or past month.'
                );
            }

            updateMonthControls();

            const report = await api(
                'reports/monthly?month=' +
                encodeURIComponent(input.value)
            );

            if (currentRequest !== requestId) {
                return;
            }

            renderReport(report);

            setText(
                'ws-monthly-status',
                'Monthly weather report: ' +
                formatMonth(
                    report.start_date.slice(0, 7)
                )
            );

        } catch (error) {

            if (currentRequest !== requestId) {
                return;
            }

            setText(
                'ws-monthly-status',
                'Unable to load report: ' + error.message
            );
        }
    }

    function initMonthly() {

        if (
            initialised ||
            !element('ws-report-monthly-view')
        ) {
            return;
        }

        initialised = true;

        const input = element('ws-monthly-month');

        element('ws-monthly-load')
            .addEventListener('click', () => {
                loadReport();
            });

        element('ws-monthly-current')
            .addEventListener('click', () => {
                loadReport(true);
            });

        element('ws-monthly-previous')
            .addEventListener('click', () => {

                input.value = shiftMonth(
                    input.value || currentMonth(),
                    -1
                );

                loadReport();
            });

        element('ws-monthly-next')
            .addEventListener('click', () => {

                const next = shiftMonth(
                    input.value || currentMonth(),
                    1
                );

                if (next <= currentMonth()) {

                    input.value = next;

                    loadReport();
                }
            });

        input.addEventListener('change', () => {
            loadReport();
        });

        document.addEventListener(
            'weatherstation:monthly-report',
            event => {

                if (event.detail && event.detail.month) {
                    input.value = event.detail.month;
                }

                loadReport();
            }
        );

        document.querySelectorAll(
            '[data-ws-target="reports"]'
        ).forEach(button => {

            button.addEventListener('click', () => {

                if (
                    !element('ws-report-monthly-view').hidden
                ) {
                    loadReport();
                }
            });
        });
    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initMonthly
        );

    } else {

        initMonthly();
    }

})();
