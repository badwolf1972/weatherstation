(function () {
    'use strict';

    const {
        element,
        valid,
        format,
        measurement,
        formatDateTime,
        formatDate,
        compass,
        createCard
    } = window.WeatherStationReports;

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

    function renderSummary(report, prefix) {

        const target = element(prefix + '-summary');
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

    function renderRainfall(report, prefix, period, adjective) {

        const target = element(prefix + '-rainfall');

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

                note = 'Complete ' + adjective + ' rainfall record.';

            } else {

                note =
                    'Partial accumulation; this may not ' +
                    'represent the entire ' + period + '.';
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
                    'Known ' + adjective + ' accumulation',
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
                            'Full-' + period + ' coverage',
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

    function renderEvents(report, prefix) {

        const target = element(prefix + '-events');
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

    window.WeatherStationPeriodCards = Object.freeze({
        renderSummary,
        renderRainfall,
        renderEvents
    });

})();
