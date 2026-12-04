(function () {
    'use strict';

    const {
        element,
        setText,
        valid,
        format,
        formatDate,
        stationDate,
        api,
        loadPreferences,
        setTimezone,
        shiftDate
    } = window.WeatherStationReports;

    let requestId = 0;
    let initialised = false;

    function currentYear() {

        return Number(
            stationDate().slice(0, 4)
        );
    }

    function selectedYear() {

        return Number(
            element('ws-annual-year').value
        );
    }

    function validYear(year) {

        return Number.isInteger(year) &&
            year >= 1970 &&
            year <= 9998 &&
            year <= currentYear();
    }

    function updateControls() {

        const year = selectedYear();
        const current = currentYear();

        element('ws-annual-year').max = current;

        element('ws-annual-previous').disabled =
            !validYear(year) || year <= 1970;

        element('ws-annual-next').disabled =
            !validYear(year) || year >= current;
    }

    function moveYear(amount) {

        const year = selectedYear() + amount;

        if (!validYear(year)) {
            return;
        }

        element('ws-annual-year').value = year;

        loadReport();
    }

    function renderCoverage(report) {

        const coverage = report.coverage;

        const percentage = report.period_finished
            ? coverage.percent
            : coverage.elapsed_percent;

        setText(
            'ws-annual-title',
            'Annual weather report ' + report.year
        );

        setText(
            'ws-annual-period',
            formatDate(report.start_date) +
            ' – ' +
            formatDate(
                shiftDate(report.end_date_exclusive, -1)
            )
        );

        setText(
            'ws-annual-coverage-value',
            format(percentage, 2) + '% ' +
            (report.period_finished
                ? 'of full year'
                : 'of elapsed year')
        );

        element('ws-annual-coverage-bar').value =
            percentage || 0;

        setText(
            'ws-annual-coverage-detail',
            `${coverage.observations} of ` +
            `${coverage.expected} annual observations · ` +
            `${format(coverage.percent, 2)}% of full year · ` +
            `${coverage.complete_days} complete days · ` +
            `${coverage.partial_days} partial days · ` +
            `${coverage.missing_days} missing days · ` +
            `${coverage.future_days} future days`
        );

        let status;

        if (coverage.observations === 0) {
            status = 'No recorded observations';
        } else if (!report.period_finished) {
            status = 'Year in progress';
        } else if (coverage.complete) {
            status = 'Complete year';
        } else {
            status = 'Incomplete year';
        }

        setText(
            'ws-annual-period-status',
            status
        );

        let message = '';

        if (coverage.observations === 0) {

            message =
                'No weather observations are available ' +
                'for this year.';

        } else if (
            report.period_finished &&
            !coverage.complete
        ) {

            message =
                'This year contains incomplete weather ' +
                'records. Statistics represent recorded ' +
                'observations only.';

        } else if (
            !report.period_finished &&
            valid(coverage.elapsed_percent) &&
            coverage.elapsed_percent < 100
        ) {

            message =
                'Some elapsed portions of this year ' +
                'have missing observations. Future months ' +
                'are excluded from elapsed coverage.';
        }

        const warning = element(
            'ws-annual-coverage-warning'
        );

        warning.textContent = message;
        warning.hidden = !message;
    }

    function renderReport(report) {

        setTimezone(report.timezone);

        renderCoverage(report);

        window.WeatherStationPeriodCards
            .renderSummary(report, 'ws-annual');

        window.WeatherStationPeriodCards
            .renderRainfall(
                report,
                'ws-annual',
                'year',
                'annual'
            );

        window.WeatherStationPeriodCards
            .renderEvents(report, 'ws-annual');

        window.WeatherStationSeasonalCharts
            .renderTemperature(report, 'ws-annual');

        window.WeatherStationSeasonalCharts
            .renderRainfall(report, 'ws-annual');

        window.WeatherStationSeasonalTables
            .renderMonthlyBreakdown(report, 'ws-annual');

        window.WeatherStationMonthlyTables
            .renderMeasurements(
                report,
                'ws-annual-measurements'
            );

        setText(
            'ws-annual-timezone',
            'Station timezone: ' + report.timezone +
            ' · Calendar days: ' +
            report.coverage.total_days +
            ' · Period length: ' +
            format(report.duration_seconds / 3600, 1) +
            ' hours. Measurement coverage refers to ' +
            'the full reporting year.'
        );

        element('ws-annual-content').hidden = false;
    }

    async function loadReport(useCurrent = false) {

        const currentRequest = ++requestId;

        setText(
            'ws-annual-status',
            'Loading annual weather report…'
        );

        element('ws-annual-content').hidden = true;

        try {

            await loadPreferences();

            if (currentRequest !== requestId) {
                return;
            }

            let endpoint = 'reports/annual';

            if (
                !useCurrent &&
                element('ws-annual-year').value
            ) {

                const year = selectedYear();

                if (!validYear(year)) {

                    throw new Error(
                        'Please select a valid current ' +
                        'or past year.'
                    );
                }

                endpoint +=
                    '?year=' + encodeURIComponent(year);
            }

            const report = await api(endpoint);

            if (currentRequest !== requestId) {
                return;
            }

            setTimezone(report.timezone);

            element('ws-annual-year').value =
                report.year;

            updateControls();

            renderReport(report);

            setText(
                'ws-annual-status',
                'Annual weather report: ' + report.year
            );

        } catch (error) {

            if (currentRequest !== requestId) {
                return;
            }

            updateControls();

            setText(
                'ws-annual-status',
                'Unable to load report: ' + error.message
            );
        }
    }

    function initAnnual() {

        if (
            initialised ||
            !element('ws-report-annual-view')
        ) {
            return;
        }

        initialised = true;

        element('ws-annual-load')
            .addEventListener('click', () => {
                loadReport();
            });

        element('ws-annual-current')
            .addEventListener('click', () => {
                loadReport(true);
            });

        element('ws-annual-previous')
            .addEventListener('click', () => {
                moveYear(-1);
            });

        element('ws-annual-next')
            .addEventListener('click', () => {
                moveYear(1);
            });

        element('ws-annual-year')
            .addEventListener('change', () => {
                updateControls();
            });

        document.addEventListener(
            'weatherstation:annual-report',
            event => {

                if (event.detail?.year !== undefined) {

                    element('ws-annual-year').value =
                        event.detail.year;
                }

                loadReport();
            }
        );

        document.querySelectorAll(
            '[data-ws-target="reports"]'
        ).forEach(button => {

            button.addEventListener('click', () => {

                if (
                    !element('ws-report-annual-view').hidden
                ) {
                    loadReport();
                }
            });
        });
    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initAnnual
        );

    } else {

        initAnnual();
    }

})();
