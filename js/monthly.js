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

    function statisticCard(icon, title, data) {

        return createCard(
            icon,
            title,
            measurement(data.average, data.unit),
            'Average of recorded observations',
            [
                [
                    'Minimum',
                    measurement(data.minimum, data.unit)
                ],
                [
                    'Minimum recorded',
                    formatDateTime(data.minimum_time)
                ],
                [
                    'Maximum',
                    measurement(data.maximum, data.unit)
                ],
                [
                    'Maximum recorded',
                    formatDateTime(data.maximum_time)
                ]
            ]
        );
    }

    function renderSummary(report) {

        const target = element('ws-monthly-summary');
        const m = report.measurements;

        target.replaceChildren();

        target.append(

            statisticCard(
                '🌡️',
                'Outdoor temperature',
                m.outdoor_temp
            ),

            statisticCard(
                '💧',
                'Outdoor humidity',
                m.outdoor_humidity
            ),

            createCard(
                '💨',
                'Wind',
                measurement(m.wind_speed.average, 'm/s'),
                'Average recorded wind speed',
                [
                    [
                        'Maximum speed',
                        measurement(
                            m.wind_speed.maximum,
                            'm/s'
                        )
                    ],
                    [
                        'Maximum gust',
                        measurement(
                            m.wind_gust.maximum,
                            'm/s'
                        )
                    ],
                    [
                        'Maximum gust recorded',
                        formatDateTime(
                            m.wind_gust.maximum_time
                        )
                    ],
                    [
                        'Mean direction',
                        compass(
                            report.wind_direction.mean_degrees
                        )
                    ]
                ],
                'Speed-weighted direction from ' +
                report.wind_direction.samples +
                ' non-calm observations.'
            ),

            statisticCard(
                '⏱️',
                'Relative pressure',
                m.pressure_relative
            ),

            statisticCard(
                '🏠',
                'Indoor temperature',
                m.indoor_temp
            ),

            statisticCard(
                '💧',
                'Indoor humidity',
                m.indoor_humidity
            )
        );
    }

    function renderRainfall(report) {

        const target = element('ws-monthly-rainfall');

        target.replaceChildren();

        [
            ['traditional', 'Traditional rainfall'],
            ['piezo', 'Piezoelectric rainfall']
        ].forEach(([type, title]) => {

            const rain = report.rainfall[type];

            let note;

            if (!valid(rain.total)) {

                note = 'No known rainfall accumulation.';

            } else if (rain.complete) {

                note = 'Complete monthly rainfall record.';

            } else {

                note =
                    'Partial accumulation; this may not ' +
                    'represent the entire month.';
            }

            if (rain.wettest_day.complete === false) {

                note +=
                    ' The wettest recorded day has ' +
                    'an incomplete rainfall record.';
            }

            target.append(

                createCard(
                    '🌧️',
                    title,
                    measurement(rain.total, 'mm'),
                    'Known monthly accumulation',
                    [
                        [
                            'Maximum intensity',
                            measurement(
                                rain.maximum_rate,
                                'mm/h'
                            )
                        ],
                        [
                            'Maximum intensity recorded',
                            formatDateTime(
                                rain.maximum_rate_time
                            )
                        ],
                        [
                            'Wettest recorded day',
                            formatDate(
                                rain.wettest_day.date
                            )
                        ],
                        [
                            'Wettest day rainfall',
                            measurement(
                                rain.wettest_day.rainfall,
                                'mm'
                            )
                        ],
                        [
                            'Observed wet days',
                            String(rain.wet_days)
                        ],
                        [
                            'Confirmed dry days',
                            String(rain.dry_days)
                        ],
                        [
                            'Unknown days',
                            String(rain.unknown_days)
                        ],
                        [
                            'Full-month coverage',
                            format(
                                rain.coverage_percent,
                                2
                            ) + '%'
                        ],
                        [
                            'Elapsed coverage',
                            valid(rain.elapsed_coverage_percent)
                                ? format(
                                    rain.elapsed_coverage_percent,
                                    2
                                ) + '%'
                                : '—'
                        ],
                        [
                            'Uncertain intervals',
                            String(rain.uncertain_intervals)
                        ],
                        [
                            'Not allocated to a day',
                            measurement(
                                rain.unallocated_within_period,
                                'mm'
                            )
                        ],
                        [
                            'Unallocated boundary rainfall',
                            measurement(
                                rain.boundary_unallocated_rainfall,
                                'mm'
                            )
                        ]
                    ],
                    note
                )
            );
        });
    }

    function renderEvents(report) {

        const target = element('ws-monthly-events');
        const m = report.measurements;

        target.replaceChildren();

        target.append(

            createCard(
                '☀️',
                'Solar irradiation',
                measurement(
                    report.solar_irradiation.estimated_wh_m2,
                    'Wh/m²'
                ),
                'Estimated accumulated solar energy',
                [
                    [
                        'Peak radiation',
                        measurement(
                            m.solar_radiation.maximum,
                            'W/m²'
                        )
                    ],
                    [
                        'Peak radiation recorded',
                        formatDateTime(
                            m.solar_radiation.maximum_time
                        )
                    ],
                    [
                        'Maximum UV index',
                        measurement(m.uv_index.maximum, '')
                    ],
                    [
                        'Solar samples',
                        String(report.solar_irradiation.samples)
                    ]
                ],
                'Estimated from recorded five-minute samples.'
            ),

            createCard(
                '❄️',
                'Air frost',
                String(report.frost.observed_days),
                'Days with observed air frost',
                [
                    [
                        'Confirmed frost-free days',
                        String(report.frost.frost_free_days)
                    ],
                    [
                        'Unknown days',
                        String(report.frost.unknown_days)
                    ],
                    [
                        'Lowest temperature',
                        measurement(
                            m.outdoor_temp.minimum,
                            'C'
                        )
                    ],
                    [
                        'Lowest temperature recorded',
                        formatDateTime(
                            m.outdoor_temp.minimum_time
                        )
                    ],
                    [
                        'Frost threshold',
                        measurement(
                            report.frost.threshold_c,
                            'C'
                        )
                    ]
                ],
                'Incomplete days without observed frost ' +
                'cannot be confirmed as frost-free.'
            )
        );
    }

    function renderReport(report) {

        setTimezone(report.timezone);

        renderCoverage(report);
        renderSummary(report);
        renderRainfall(report);
        renderEvents(report);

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
