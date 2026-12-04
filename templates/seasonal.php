<div id="ws-report-seasonal-view" hidden>

    <div id="ws-seasonal-content" hidden>

        <div class="ws-panel ws-report-coverage">

            <div class="ws-report-heading">
                <h3 id="ws-seasonal-title">Seasonal report</h3>
                <span id="ws-seasonal-period-status">--</span>
            </div>

            <p id="ws-seasonal-period">--</p>

            <div id="ws-seasonal-coverage-value">--</div>

            <progress id="ws-seasonal-coverage-bar"
                      aria-label="Seasonal recording coverage"
                      max="100"
                      value="0">
            </progress>

            <p id="ws-seasonal-coverage-detail">--</p>

            <p id="ws-seasonal-coverage-warning"
               class="ws-report-warning"
               hidden></p>

        </div>

        <h3>Seasonal weather summary</h3>

        <div id="ws-seasonal-summary"
             class="ws-report-grid"></div>

        <div class="ws-panel ws-monthly-chart-panel">

            <h3>Monthly outdoor temperatures</h3>

            <div id="ws-seasonal-temperature-chart"
                 class="ws-monthly-chart"></div>

            <p class="ws-monthly-chart-note">
                Recorded monthly minimum, average and maximum
                temperatures. Missing observations are not
                interpolated.
            </p>

        </div>

        <h3>Seasonal rainfall statistics</h3>

        <div id="ws-seasonal-rainfall"
             class="ws-report-grid"></div>

        <div class="ws-panel ws-monthly-chart-panel">

            <h3>Monthly rainfall comparison</h3>

            <div id="ws-seasonal-rainfall-chart"
                 class="ws-monthly-chart"></div>

            <p class="ws-monthly-chart-note">
                Traditional and piezoelectric rainfall accumulation.
                Partial records may underestimate monthly rainfall.
                Rainfall spanning missing month boundaries may
                contribute to the seasonal total without being
                assigned to an individual month.
            </p>

        </div>

        <h3>Solar radiation and weather events</h3>

        <div id="ws-seasonal-events"
             class="ws-report-grid"></div>

        <div class="ws-panel ws-report-details">

            <h3>Monthly breakdown</h3>

            <p class="ws-monthly-chart-note">
                Select a month to open its detailed monthly report.
            </p>

            <div class="ws-report-table-wrapper">

                <table class="ws-report-table">

                    <thead>
                        <tr>
                            <th>Month</th>
                            <th>Minimum temp.</th>
                            <th>Average temp.</th>
                            <th>Maximum temp.</th>
                            <th>Humidity</th>
                            <th>Average wind</th>
                            <th>Maximum gust</th>
                            <th>Traditional rain</th>
                            <th>Piezo rain</th>
                            <th>Solar energy</th>
                            <th>Frost days</th>
                            <th>Coverage</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody id="ws-seasonal-months"></tbody>

                </table>

            </div>

        </div>

        <div class="ws-panel ws-report-details">

            <h3>Detailed measurement statistics</h3>

            <div class="ws-report-table-wrapper">

                <table class="ws-report-table">

                    <thead>
                        <tr>
                            <th>Measurement</th>
                            <th>Minimum</th>
                            <th>Date and time</th>
                            <th>Average</th>
                            <th>Maximum</th>
                            <th>Date and time</th>
                            <th>Samples</th>
                            <th>Coverage</th>
                        </tr>
                    </thead>

                    <tbody id="ws-seasonal-measurements"></tbody>

                </table>

            </div>

        </div>

        <div class="ws-panel ws-report-notes">

            <h3>About this report</h3>

            <p id="ws-seasonal-timezone">--</p>

            <p>
                Seasons follow meteorological calendar definitions
                for the configured station hemisphere. The selected
                year is the year in which the season begins.
            </p>

            <p>
                Seasonal averages are weighted by the number
                of recorded observations rather than averaging
                monthly averages.
            </p>

            <p>
                Rainfall totals represent known accumulation.
                Seasonal totals may differ from the sum of
                individual monthly totals when recording gaps
                span month boundaries.
            </p>

            <p>
                Missing observations and future months are not
                treated as zero. Dry days and frost-free days
                require sufficient complete records.
            </p>

            <p>
                Solar irradiation is estimated from recorded
                five-minute observations without extrapolating
                missing samples.
            </p>

        </div>

    </div>

</div>
