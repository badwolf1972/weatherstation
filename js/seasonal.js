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
        getPreferences,
        setTimezone,
        shiftDate
    } = window.WeatherStationReports;

    const seasons = {
        north: {
            spring: 3,
            summer: 6,
            autumn: 9,
            winter: 12
        },
        south: {
            autumn: 3,
            winter: 6,
            spring: 9,
            summer: 12
        }
    };

    let requestId = 0;
    let initialised = false;
    let loadedHemisphere = null;

    function hemisphere() {
        return getPreferences().station_hemisphere === 'south'
            ? 'south'
            : 'north';
    }

    function seasonFromMonth(year, month) {

        if (month <= 2) {
            year--;
            month = 12;
        } else if (month <= 5) {
            month = 3;
        } else if (month <= 8) {
            month = 6;
        } else if (month <= 11) {
            month = 9;
        } else {
            month = 12;
        }

        const season = Object.keys(
            seasons[hemisphere()]
        ).find(key =>
            seasons[hemisphere()][key] === month
        );

        return {year, season};
    }

    function currentSeason() {

        const date = stationDate();

        return seasonFromMonth(
            Number(date.slice(0, 4)),
            Number(date.slice(5, 7))
        );
    }

    function selectedSeason() {

        return {
            year: Number(
                element('ws-seasonal-year').value
            ),
            season:
                element('ws-seasonal-season').value
        };
    }

    function setSelection(selection) {

        element('ws-seasonal-year').value =
            selection.year;

        element('ws-seasonal-season').value =
            selection.season;
    }

    function seasonIndex(selection) {

        return selection.year * 12 +
            seasons[hemisphere()][selection.season] - 1;
    }

    function validSelection(selection) {

        return Number.isInteger(selection.year) &&
            selection.year >= 1970 &&
            selection.year <= 9998 &&
            Object.hasOwn(
                seasons[hemisphere()],
                selection.season
            );
    }

    function updateControls() {

        const selected = selectedSeason();
        const current = currentSeason();

        element('ws-seasonal-year').max =
            current.year;

        const valid = validSelection(selected);

        element('ws-seasonal-next').disabled =
            !valid ||
            seasonIndex(selected) >= seasonIndex(current);

        element('ws-seasonal-previous').disabled =
            !valid ||
            seasonIndex(selected) <= 1970 * 12 + 2;
    }

    function moveSeason(amount) {

        const selected = selectedSeason();

        if (!validSelection(selected)) {
            return;
        }

        const index = seasonIndex(selected) +
            amount * 3;

        const year = Math.floor(index / 12);
        const month = index % 12 + 1;

        const next = seasonFromMonth(year, month);

        if (
            validSelection(next) &&
            seasonIndex(next) <=
                seasonIndex(currentSeason())
        ) {
            setSelection(next);
            loadReport();
        }
    }

    function renderCoverage(report) {

        const coverage = report.coverage;

        const percentage = report.period_finished
            ? coverage.percent
            : coverage.elapsed_percent;

        setText(
            'ws-seasonal-title',
            report.season.label
        );

        setText(
            'ws-seasonal-period',
            formatDate(report.start_date) +
            ' – ' +
            formatDate(
                shiftDate(report.end_date_exclusive, -1)
            ) +
            ' · ' +
            (report.season.hemisphere === 'south'
                ? 'Southern Hemisphere'
                : 'Northern Hemisphere')
        );

        setText(
            'ws-seasonal-coverage-value',
            format(percentage, 2) + '% ' +
            (report.period_finished
                ? 'of full season'
                : 'of elapsed season')
        );

        element('ws-seasonal-coverage-bar').value =
            percentage || 0;

        setText(
            'ws-seasonal-coverage-detail',
            `${coverage.observations} of ` +
            `${coverage.expected} seasonal observations · ` +
            `${format(coverage.percent, 2)}% of full season · ` +
            `${coverage.complete_days} complete days · ` +
            `${coverage.partial_days} partial days · ` +
            `${coverage.missing_days} missing days · ` +
            `${coverage.future_days} future days`
        );

        let status;

        if (coverage.observations === 0) {
            status = 'No recorded observations';
        } else if (!report.period_finished) {
            status = 'Season in progress';
        } else if (coverage.complete) {
            status = 'Complete season';
        } else {
            status = 'Incomplete season';
        }

        setText(
            'ws-seasonal-period-status',
            status
        );

        let message = '';

        if (coverage.observations === 0) {

            message =
                'No weather observations are available ' +
                'for this season.';

        } else if (
            report.period_finished &&
            !coverage.complete
        ) {

            message =
                'This season contains incomplete weather ' +
                'records. Statistics represent recorded ' +
                'observations only.';

        } else if (
            !report.period_finished &&
            valid(coverage.elapsed_percent) &&
            coverage.elapsed_percent < 100
        ) {

            message =
                'Some elapsed portions of this season ' +
                'have missing observations. Future months ' +
                'are excluded from elapsed coverage.';
        }

        const warning = element(
            'ws-seasonal-coverage-warning'
        );

        warning.textContent = message;
        warning.hidden = !message;
    }

    function renderReport(report) {

        setTimezone(report.timezone);

        renderCoverage(report);

        window.WeatherStationPeriodCards
            .renderSummary(report, 'ws-seasonal');

        window.WeatherStationPeriodCards
            .renderRainfall(
                report,
                'ws-seasonal',
                'season',
                'seasonal'
            );

        window.WeatherStationPeriodCards
            .renderEvents(report, 'ws-seasonal');

        window.WeatherStationSeasonalCharts
            .renderTemperature(report);

        window.WeatherStationSeasonalCharts
            .renderRainfall(report);

        window.WeatherStationSeasonalTables
            .renderMonthlyBreakdown(report);

        window.WeatherStationMonthlyTables
            .renderMeasurements(
                report,
                'ws-seasonal-measurements'
            );

        setText(
            'ws-seasonal-timezone',
            'Station timezone: ' + report.timezone +
            ' · Calendar days: ' +
            report.coverage.total_days +
            ' · Period length: ' +
            format(report.duration_seconds / 3600, 1) +
            ' hours. Measurement coverage refers to ' +
            'the full reporting season.'
        );

        element('ws-seasonal-content').hidden = false;
    }

    async function loadReport(useCurrent = false) {

        const currentRequest = ++requestId;

        setText(
            'ws-seasonal-status',
            'Loading seasonal weather report…'
        );

        element('ws-seasonal-content').hidden = true;

        try {

            await loadPreferences();

            if (currentRequest !== requestId) {
                return;
            }

            const configuredHemisphere = hemisphere();

            const resetSelection =
                useCurrent ||
                !element('ws-seasonal-year').value ||
                loadedHemisphere !== configuredHemisphere;

            loadedHemisphere = configuredHemisphere;

            let endpoint = 'reports/seasonal';

            if (!resetSelection) {

                const selected = selectedSeason();

                if (
                    !validSelection(selected) ||
                    seasonIndex(selected) >
                        seasonIndex(currentSeason())
                ) {
                    throw new Error(
                        'Please select a valid current ' +
                        'or past season.'
                    );
                }

                endpoint +=
                    '?year=' +
                    encodeURIComponent(selected.year) +
                    '&season=' +
                    encodeURIComponent(selected.season);
            }

            const report = await api(endpoint);

            if (currentRequest !== requestId) {
                return;
            }

            setTimezone(report.timezone);

            setSelection({
                year: report.season.year,
                season: report.season.season
            });

            updateControls();

            renderReport(report);

            setText(
                'ws-seasonal-status',
                'Seasonal weather report: ' +
                report.season.label
            );

        } catch (error) {

            if (currentRequest !== requestId) {
                return;
            }

            updateControls();

            setText(
                'ws-seasonal-status',
                'Unable to load report: ' + error.message
            );
        }
    }

    function initSeasonal() {

        if (
            initialised ||
            !element('ws-report-seasonal-view')
        ) {
            return;
        }

        initialised = true;

        element('ws-seasonal-load')
            .addEventListener('click', () => {
                loadReport();
            });

        element('ws-seasonal-current')
            .addEventListener('click', () => {
                loadReport(true);
            });

        element('ws-seasonal-previous')
            .addEventListener('click', () => {
                moveSeason(-1);
            });

        element('ws-seasonal-next')
            .addEventListener('click', () => {
                moveSeason(1);
            });

        element('ws-seasonal-year')
            .addEventListener('change', () => {
                updateControls();
            });

        element('ws-seasonal-season')
            .addEventListener('change', () => {
                updateControls();
            });

        document.addEventListener(
            'weatherstation:seasonal-report',
            () => {
                loadReport();
            }
        );

        document.querySelectorAll(
            '[data-ws-target="reports"]'
        ).forEach(button => {

            button.addEventListener('click', () => {

                if (
                    !element('ws-report-seasonal-view').hidden
                ) {
                    loadReport();
                }
            });
        });
    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initSeasonal
        );

    } else {

        initSeasonal();
    }

})();
