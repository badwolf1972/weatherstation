(function () {
    'use strict';

    const metrics = {
        outdoor_temp: 'Outdoor temperature',
        indoor_temp: 'Indoor temperature',
        outdoor_humidity: 'Outdoor humidity',
        indoor_humidity: 'Indoor humidity',
        feels_like: 'Feels like',
        dew_point: 'Dew point',
        pressure_relative: 'Relative pressure',
        pressure_absolute: 'Absolute pressure',
        wind_speed: 'Wind speed',
        wind_gust: 'Wind gust',
        solar_radiation: 'Solar radiation',
        uv_index: 'UV index',
        vpd: 'Vapour pressure deficit'
    };

    let preferences = {
        station_timezone: 'UTC',
        units: {
            temperature: 'C',
            wind: 'mph',
            rain: 'mm',
            pressure: 'hPa'
        }
    };

    let requestId = 0;
    let initialised = false;

    function element(id) {
        return document.getElementById(id);
    }

    function setText(id, value) {
        const target = element(id);

        if (target) {
            target.textContent = value;
        }
    }

    function valid(value) {
        return value !== null &&
            value !== undefined &&
            value !== '' &&
            Number.isFinite(Number(value));
    }

    function format(value, decimals = 1) {
        if (!valid(value)) {
            return '—';
        }

        return Number(value).toFixed(decimals);
    }

    function measurement(value, unit) {

        if (!valid(value)) {
            return '—';
        }

        let number = Number(value);
        let displayUnit = unit;
        let decimals = 1;

        const units = preferences.units;

        switch (unit) {

            case 'C':
                if (units.temperature === 'F') {
                    number = number * 9 / 5 + 32;
                    displayUnit = '°F';
                } else {
                    displayUnit = '°C';
                }
                break;

            case 'm/s':
                displayUnit = units.wind || 'mph';
                decimals = 2;

                if (displayUnit === 'mph') {
                    number *= 2.236936292;
                } else if (displayUnit === 'km/h') {
                    number *= 3.6;
                } else if (displayUnit === 'kn') {
                    number *= 1.943844492;
                }
                break;

            case 'mm':
            case 'mm/h':
                if (units.rain === 'in') {
                    number /= 25.4;
                    displayUnit = unit === 'mm'
                        ? 'in'
                        : 'in/h';

                    decimals = 3;
                }
                break;

            case 'hPa':
                displayUnit = units.pressure || 'hPa';

                if (displayUnit === 'inHg') {
                    number *= 0.029529983;
                    decimals = 2;
                } else if (displayUnit === 'kPa') {
                    number /= 10;
                    decimals = 2;
                }
                break;

            case 'kPa':
                decimals = 3;
                break;

            case 'W/m²':
            case 'Wh/m²':
                decimals = 2;
                break;

            case '%':
                decimals = 1;
                break;

            case '':
                decimals = 1;
                break;
        }

        return format(number, decimals) +
            (displayUnit ? ' ' + displayUnit : '');
    }

    function stationDate() {

        const parts = new Intl.DateTimeFormat(
            'en-GB',
            {
                timeZone: preferences.station_timezone,
                year: 'numeric',
                month: '2-digit',
                day: '2-digit'
            }
        ).formatToParts(new Date());

        const values = {};

        parts.forEach(part => {
            values[part.type] = part.value;
        });

        return `${values.year}-${values.month}-${values.day}`;
    }

    function shiftDate(date, days) {

        const value = new Date(date + 'T12:00:00Z');

        value.setUTCDate(value.getUTCDate() + days);

        return value.toISOString().slice(0, 10);
    }

    function formatTime(timestamp) {

        if (!valid(timestamp)) {
            return '—';
        }

        return new Intl.DateTimeFormat(
            'en-GB',
            {
                timeZone: preferences.station_timezone,
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hourCycle: 'h23',
                timeZoneName: 'short'
            }
        ).format(new Date(Number(timestamp) * 1000));
    }

    function compass(degrees) {

        if (!valid(degrees)) {
            return '—';
        }

        const directions = [
            'N', 'NNE', 'NE', 'ENE',
            'E', 'ESE', 'SE', 'SSE',
            'S', 'SSW', 'SW', 'WSW',
            'W', 'WNW', 'NW', 'NNW'
        ];

        const angle = ((Number(degrees) % 360) + 360) % 360;

        const index = Math.round(angle / 22.5) % 16;

        return directions[index] + ' ' +
            format(angle, 0) + '°';
    }

    async function api(endpoint) {

        const response = await fetch(
            OC.generateUrl('/apps/weatherstation/api/' + endpoint),
            {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    requesttoken: OC.requestToken,
                    Accept: 'application/json'
                }
            }
        );

        let result;

        try {
            result = await response.json();
        } catch (error) {
            throw new Error('HTTP ' + response.status);
        }

        if (!response.ok || !result.success) {
            throw new Error(
                result.error || 'HTTP ' + response.status
            );
        }

        return result.data;
    }

    async function loadPreferences() {

        const data = await api('configuration');

        preferences = {
            ...preferences,
            ...data,
            units: {
                ...preferences.units,
                ...data.units
            }
        };
    }

    function createNode(tag, className, text) {

        const node = document.createElement(tag);

        if (className) {
            node.className = className;
        }

        if (text !== undefined) {
            node.textContent = text;
        }

        return node;
    }

    function createCard(
        icon,
        title,
        value,
        caption,
        rows = [],
        note = ''
    ) {

        const card = createNode(
            'div',
            'ws-report-card'
        );

        const heading = createNode(
            'div',
            'ws-report-card-heading'
        );

        const symbol = createNode(
            'span',
            'ws-report-card-icon',
            icon
        );

        symbol.setAttribute('aria-hidden', 'true');

        heading.append(
            symbol,
            createNode('span', '', title)
        );

        card.append(
            heading,
            createNode(
                'div',
                'ws-report-card-value',
                value
            ),
            createNode(
                'div',
                'ws-report-card-caption',
                caption
            )
        );

        if (rows.length) {

            const container = createNode(
                'div',
                'ws-report-card-rows'
            );

            rows.forEach(([label, reading]) => {

                const row = createNode(
                    'div',
                    'ws-report-card-row'
                );

                row.append(
                    createNode(
                        'span',
                        'ws-report-card-label',
                        label
                    ),
                    createNode(
                        'span',
                        'ws-report-card-reading',
                        reading
                    )
                );

                container.append(row);
            });

            card.append(container);
        }

        if (note) {
            card.append(
                createNode(
                    'p',
                    'ws-report-card-note',
                    note
                )
            );
        }

        return card;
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
            coverage.percent || 0;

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

        preferences.station_timezone = report.timezone;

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

        document.querySelectorAll(
            '[data-ws-target="reports"]'
        ).forEach(button => {

            button.addEventListener('click', () => {
                loadReport();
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
