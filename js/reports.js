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
        shiftDate,
        formatTime,
        compass,
        api,
        loadPreferences,
        createNode,
        createCard,
        setTimezone
    } = window.WeatherStationReports;

    let requestId = 0;
    let initialised = false;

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
                    'Minimum time',
                    formatTime(data.minimum_time)
                ],
                [
                    'Maximum',
                    measurement(data.maximum, data.unit)
                ],
                [
                    'Maximum time',
                    formatTime(data.maximum_time)
                ]
            ]
        );
    }

    function renderCoverage(report) {

        const coverage = report.coverage;

        const percentage = report.day_finished
            ? coverage.percent
            : coverage.elapsed_percent;

        setText(
            'ws-report-coverage-value',
            format(percentage, 2) + '% ' +
            (report.day_finished
                ? 'of full day'
                : 'of elapsed day')
        );

        element('ws-report-coverage-bar').value =
            percentage || 0;

        setText(
            'ws-report-coverage-detail',
            `${coverage.observations} of ` +
            `${coverage.expected} daily observations · ` +
            `${format(coverage.percent, 2)}% of full day`
        );

        let status;

        if (coverage.observations === 0) {
            status = 'No recorded observations';
        } else if (!report.day_finished) {
            status = 'Day in progress';
        } else if (coverage.complete) {
            status = 'Complete day';
        } else {
            status = 'Incomplete day';
        }

        setText('ws-report-day-status', status);

        const warning = element(
            'ws-report-coverage-warning'
        );

        let message = '';

        if (coverage.observations === 0) {
            message =
                'No weather observations are available ' +
                'for this date.';
        } else if (
            report.day_finished &&
            !coverage.complete
        ) {
            message =
                'This report covers only part of the day. ' +
                'Recorded averages and extremes may not ' +
                'represent the entire day.';
        } else if (
            !report.day_finished &&
            coverage.elapsed_percent < 100
        ) {
            message =
                'Some scheduled observations have not ' +
                'been recorded. The latest sample may ' +
                'still be awaiting collection.';
        }

        warning.textContent = message;
        warning.hidden = !message;
    }

    function renderSummary(report) {

        const target = element('ws-report-summary');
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
                measurement(
                    m.wind_speed.average,
                    'm/s'
                ),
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
                        'Maximum gust time',
                        formatTime(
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
                'Wind direction is speed-weighted using ' +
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

        const target = element('ws-report-rainfall');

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
                note = 'Complete daily rainfall record.';
            } else {
                note =
                    'Partial accumulation; this may not ' +
                    'represent the entire day.';
            }

            target.append(
                createCard(
                    '🌧️',
                    title,
                    measurement(rain.total, 'mm'),
                    'Known recorded accumulation',
                    [
                        [
                            'Maximum intensity',
                            measurement(
                                rain.maximum_rate,
                                'mm/h'
                            )
                        ],
                        [
                            'Coverage',
                            format(
                                rain.coverage_percent,
                                2
                            ) + '%'
                        ],
                        [
                            'Known intervals',
                            String(rain.known_intervals)
                        ],
                        [
                            'Uncertain intervals',
                            String(rain.uncertain_intervals)
                        ],
                        [
                            'Unallocated rainfall',
                            measurement(
                                rain.unallocated_rainfall,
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

        const target = element('ws-report-events');
        const m = report.measurements;

        target.replaceChildren();

        let frostStatus;
        let frostNote;

        if (report.frost.observed === true) {

            frostStatus = 'Observed';
            frostNote =
                'A recorded air temperature fell below 0°C.';

        } else if (report.frost.observed === false) {

            frostStatus = 'Not observed';
            frostNote =
                'No sub-zero air temperatures were recorded ' +
                'during the complete daily record.';

        } else if (!valid(m.outdoor_temp.minimum)) {

            frostStatus = 'No data';
            frostNote =
                'No temperature observations are available.';

        } else {

            frostStatus = 'Not observed so far';
            frostNote =
                'Final frost status cannot be determined ' +
                'from an incomplete daily record.';
        }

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
                        'Peak radiation time',
                        formatTime(
                            m.solar_radiation.maximum_time
                        )
                    ],
                    [
                        'Maximum UV index',
                        measurement(
                            m.uv_index.maximum,
                            ''
                        )
                    ],
                    [
                        'Solar samples',
                        String(
                            report.solar_irradiation.samples
                        )
                    ]
                ],
                'Estimated from recorded five-minute samples.'
            ),

            createCard(
                '❄️',
                'Air frost',
                frostStatus,
                'Recorded air temperature below freezing',
                [
                    [
                        'Minimum temperature',
                        measurement(
                            m.outdoor_temp.minimum,
                            'C'
                        )
                    ],
                    [
                        'Minimum time',
                        formatTime(
                            m.outdoor_temp.minimum_time
                        )
                    ],
                    [
                        'Frost threshold',
                        measurement(0, 'C')
                    ]
                ],
                frostNote
            )
        );
    }

    function renderMeasurements(report) {

        const target = element(
            'ws-report-measurements'
        );

        target.replaceChildren();

        Object.entries(metrics).forEach(
            ([key, label]) => {

                const data = report.measurements[key];

                if (!data) {
                    return;
                }

                const row = document.createElement('tr');

                const values = [
                    label,
                    measurement(data.minimum, data.unit),
                    formatTime(data.minimum_time),
                    measurement(data.average, data.unit),
                    measurement(data.maximum, data.unit),
                    formatTime(data.maximum_time),
                    String(data.samples),
                    format(data.coverage_percent, 2) + '%'
                ];

                values.forEach((value, index) => {

                    const cell = createNode(
                        index === 0 ? 'th' : 'td',
                        '',
                        value
                    );

                    if (index === 0) {
                        cell.scope = 'row';
                    }

                    row.append(cell);
                });

                target.append(row);
            }
        );
    }

    function renderReport(report) {

        setTimezone(report.timezone);

        renderCoverage(report);
        renderSummary(report);
        renderRainfall(report);
        renderEvents(report);
        renderMeasurements(report);

        setText(
            'ws-report-timezone',
            'Station timezone: ' + report.timezone +
            ' · Day length: ' +
            format(report.duration_seconds / 3600, 1) +
            ' hours. Measurement coverage refers to ' +
            'the full reporting day.'
        );

        element('ws-report-content').hidden = false;
    }

    function updateDateControls() {

        const input = element('ws-report-date');

        input.max = stationDate();

        element('ws-report-next').disabled =
            !input.value || input.value >= input.max;
    }

    async function loadReport(useToday = false) {

        const currentRequest = ++requestId;
        const input = element('ws-report-date');

        setText(
            'ws-report-status',
            'Loading daily weather report…'
        );

        element('ws-report-content').hidden = true;

        try {

            await loadPreferences();

            if (currentRequest !== requestId) {
                return;
            }

            const today = stationDate();

            input.max = today;

            if (useToday || !input.value) {
                input.value = today;
            }

            if (input.value > today) {
                throw new Error(
                    'Future dates cannot be selected.'
                );
            }

            const date = input.value;

            updateDateControls();

            const report = await api(
                'reports/daily?date=' +
                encodeURIComponent(date)
            );

            if (currentRequest !== requestId) {
                return;
            }

            renderReport(report);

            setText(
                'ws-report-status',
                'Daily weather report: ' + report.date
            );

        } catch (error) {

            if (currentRequest !== requestId) {
                return;
            }

            setText(
                'ws-report-status',
                'Unable to load report: ' + error.message
            );
        }
    }

    function initReports() {

        if (initialised || !element('ws-reports')) {
            return;
        }

        initialised = true;

        const input = element('ws-report-date');

        element('ws-report-load')
            .addEventListener('click', () => {
                loadReport();
            });

        element('ws-report-today')
            .addEventListener('click', () => {
                loadReport(true);
            });

        element('ws-report-previous')
            .addEventListener('click', () => {

                input.value = shiftDate(
                    input.value || stationDate(),
                    -1
                );

                loadReport();
            });

        element('ws-report-next')
            .addEventListener('click', () => {

                const next = shiftDate(
                    input.value || stationDate(),
                    1
                );

                if (next <= stationDate()) {
                    input.value = next;
                    loadReport();
                }
            });

        input.addEventListener('change', () => {
            loadReport();
        });

        document.addEventListener(
            'weatherstation:daily-report',
            event => {

                if (event.detail && event.detail.date) {
                    input.value = event.detail.date;
                }

                loadReport();
            }
        );


        document.querySelectorAll(
            '[data-ws-target="reports"]'
        ).forEach(button => {

            button.addEventListener('click', () => {

                if (!element('ws-report-daily-view').hidden) {
                    loadReport();
                }
            });
        });
    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initReports
        );

    } else {

        initReports();
    }

})();
