<?php
style('weatherstation', 'style');
style('weatherstation', 'history');
style('weatherstation', 'rainfall');
style('weatherstation', 'reports');
style('weatherstation', 'monthly');
style('weatherstation', 'seasonal');
style('weatherstation', 'annual');
script('weatherstation', 'dashboard');
script('weatherstation', 'history');
script('weatherstation', 'rainfall');
script('weatherstation', 'report-common');
script('weatherstation', 'period-cards');
script('weatherstation', 'report-navigation');
script('weatherstation', 'reports');
script('weatherstation', 'monthly-charts');
script('weatherstation', 'monthly-tables');
script('weatherstation', 'monthly');
script('weatherstation', 'seasonal-charts');
script('weatherstation', 'seasonal-tables');
script('weatherstation', 'seasonal');
script('weatherstation', 'annual');
?>

<div id="ws-shell">

<aside id="ws-navigation">
    <div class="ws-nav-brand">WeatherStation</div>
    <nav aria-label="WeatherStation navigation">

        <button type="button"
                class="ws-nav-button"
                data-ws-target="dashboard">
            <span aria-hidden="true">▦</span>
            Dashboard
        </button>

        <button type="button"
                class="ws-nav-button"
                data-ws-target="live">
            <span aria-hidden="true">☀</span>
            Live weather
        </button>

        <button type="button"
                class="ws-nav-button"
                data-ws-target="rainfall">
            <span aria-hidden="true">☂</span>
            Rainfall
        </button>

        <button type="button"
                class="ws-nav-button"
                data-ws-target="sensors">
            <span aria-hidden="true">◉</span>
            Sensors
        </button>

        <button type="button"
                class="ws-nav-button"
                data-ws-target="history">
            <span aria-hidden="true">▥</span>
            Historical data
        </button>

        <button type="button"
                class="ws-nav-button"
                data-ws-target="reports">
            <span aria-hidden="true">▤</span>
            Reports
        </button>

        <?php if ($_['isAdmin']): ?>
        <button type="button"
                class="ws-nav-button"
                data-ws-target="settings">
            <span aria-hidden="true">⚙</span>
            Settings
        </button>
        <?php endif; ?>

    </nav>
    <div class="ws-nav-version">Version <?php p($_['version']); ?></div>
</aside>

<div id="weatherstation-dashboard">

    <header class="ws-header">
        <div>
            <h1>WeatherStation</h1>
            <p>Personal weather station monitoring and analysis</p>
        </div>
        <button id="ws-refresh" type="button">Refresh now</button>
    </header>

    <div class="ws-status-bar">
        <div>
            <span id="ws-status-dot" class="ws-dot"></span>
            <strong id="ws-status">Connecting to gateway...</strong>
        </div>
        <span id="ws-firmware">Detecting gateway...</span>
        <span id="ws-updated">Waiting for data</span>
    </div>

    <h2 data-ws-page="dashboard" data-ws-section="outdoor">Outdoor conditions</h2>
<div data-ws-page="dashboard" class="ws-grid">

        <div class="ws-card">
            <span class="ws-icon">🌡️</span>
            <span class="ws-label">Temperature</span>
            <strong id="ws-temperature">--</strong>
            <small>Outdoor temperature</small>
        </div>

        <div class="ws-card">
            <span class="ws-icon">💧</span>
            <span class="ws-label">Humidity</span>
            <strong id="ws-humidity">--</strong>
            <small>Relative humidity</small>
        </div>

        <div class="ws-card">
            <span class="ws-icon">🌡️</span>
            <span class="ws-label">Feels like</span>
            <strong id="ws-feelslike">--</strong>
            <small>Apparent temperature</small>
        </div>

        <div class="ws-card">
            <span class="ws-icon">💨</span>
            <span class="ws-label">Wind speed</span>
            <strong id="ws-wind">--</strong>
            <small id="ws-gust">Gust: --</small>
        </div>

        <div class="ws-card">
            <span class="ws-icon">🧭</span>
            <span class="ws-label">Wind direction</span>
            <strong id="ws-direction">--</strong>
            <small>Compass direction</small>
        </div>

        <div class="ws-card">
            <span class="ws-icon">⏱️</span>
            <span class="ws-label">Pressure</span>
            <strong id="ws-pressure">--</strong>
            <small id="ws-absolute">Absolute: --</small>
        </div>

        <div class="ws-card">
            <span class="ws-icon">☀️</span>
            <span class="ws-label">Solar radiation</span>
            <strong id="ws-solar">--</strong>
            <small>Solar irradiance</small>
        </div>

        <div class="ws-card">
            <span class="ws-icon">🔆</span>
            <span class="ws-label">UV index</span>
            <strong id="ws-uv">--</strong>
            <small>Ultraviolet radiation</small>
        </div>

    </div>

    <h2 data-ws-page="dashboard" data-ws-section="rain-summary">Rainfall</h2>
<div data-ws-page="dashboard" class="ws-grid">

        <div class="ws-card">
            <span class="ws-icon">🌧️</span>
            <span class="ws-label">Traditional rainfall</span>
            <strong id="ws-rain">--</strong>
            <small id="ws-rain-rate">Rain rate: --</small>
        </div>

        <div class="ws-card">
            <span class="ws-icon">🌧️</span>
            <span class="ws-label">Piezo rainfall</span>
            <strong id="ws-piezo">--</strong>
            <small id="ws-piezo-rate">Rain rate: --</small>
        </div>

    </div>

    <h2 data-ws-page="live" data-ws-section="indoor">Indoor and environmental conditions</h2>
<div data-ws-page="live" class="ws-grid">

        <div class="ws-card">
            <span class="ws-icon">🏠</span>
            <span class="ws-label">Indoor temperature</span>
            <strong id="ws-indoor-temp">--</strong>
            <small>Indoor sensor</small>
        </div>

        <div class="ws-card">
            <span class="ws-icon">💧</span>
            <span class="ws-label">Indoor humidity</span>
            <strong id="ws-indoor-humidity">--</strong>
            <small>Relative humidity</small>
        </div>

        <div class="ws-card">
            <span class="ws-icon">🌫️</span>
            <span class="ws-label">PM2.5</span>
            <strong id="ws-pm25">--</strong>
            <small>Fine particulate matter</small>
        </div>

        <div class="ws-card">
            <span class="ws-icon">🌱</span>
            <span class="ws-label">Soil moisture</span>
            <strong id="ws-soil">--</strong>
            <small>Channel 1</small>
        </div>

    </div>


    <div id="ws-extended">

        <h2 data-ws-page="live" data-ws-section="atmosphere">Additional atmospheric conditions</h2>
<div data-ws-page="live" class="ws-grid">

            <div class="ws-card">
                <span class="ws-label">Dew point</span>
                <strong id="ws-dewpoint">--</strong>
                <small>Condensation temperature</small>
            </div>

            <div class="ws-card">
                <span class="ws-label">Vapour pressure deficit</span>
                <strong id="ws-vpd">--</strong>
                <small>Atmospheric moisture deficit</small>
            </div>

            <div class="ws-card">
                <span class="ws-label">Maximum daily gust</span>
                <strong id="ws-max-gust">--</strong>
                <small>Gateway reported maximum</small>
            </div>

            <div class="ws-card">
                <span class="ws-label">PM2.5 24-hour average</span>
                <strong id="ws-pm-average">--</strong>
                <small id="ws-aqi">AQI: --</small>
            </div>

        </div>

        <h2 data-ws-page="dashboard" data-ws-section="compass">Wind compass</h2>
<div data-ws-page="dashboard" class="ws-panel ws-compass-panel">

            <svg class="ws-compass" viewBox="0 0 200 200"
                 aria-label="Wind direction compass">

                <circle cx="100" cy="100" r="74"
                        fill="none" stroke="currentColor"
                        stroke-opacity=".3" stroke-width="2"/>

                <circle cx="100" cy="100" r="58"
                        fill="none" stroke="currentColor"
                        stroke-opacity=".12"/>

                <g fill="currentColor" text-anchor="middle"
                   font-size="13">
                    <text x="100" y="18">N</text>
                    <text x="185" y="105">E</text>
                    <text x="100" y="195">S</text>
                    <text x="15" y="105">W</text>
                    <text x="157" y="43">NE</text>
                    <text x="157" y="164">SE</text>
                    <text x="43" y="164">SW</text>
                    <text x="43" y="43">NW</text>
                </g>

                <g id="ws-compass-needle">
                    <path d="M100 32 L114 110 L100 98 L86 110 Z"
                          fill="#36a269"/>
                    <path d="M100 168 L114 110 L100 120 L86 110 Z"
                          fill="currentColor" opacity=".25"/>
                </g>

                <circle cx="100" cy="100" r="5"
                        fill="currentColor"/>
            </svg>

            <div class="ws-compass-readings">
                <span class="ws-label">Wind coming from</span>
                <strong id="ws-compass-direction">--</strong>
                <span id="ws-compass-speed">Speed: --</span>
                <span id="ws-compass-gust">Gust: --</span>
            </div>

        </div>

        <h2 data-ws-page="rainfall" data-ws-section="rain-statistics">Rainfall statistics</h2>
<div data-ws-page="rainfall" class="ws-panel ws-table-wrapper">

            <table class="ws-sensor-table">
                <thead>
                    <tr>
                        <th>Period</th>
                        <th>Traditional</th>
                        <th>Piezo</th>
                    </tr>
                </thead>
                <tbody id="ws-rain-statistics"></tbody>
            </table>

        </div>



    <section data-ws-page="rainfall"
             id="ws-rainfall-history">

        <h2>Historical rainfall comparison</h2>

        <div class="ws-panel ws-history-controls">

            <div class="ws-history-field">
                <label for="ws-rain-range">Date range</label>
                <select id="ws-rain-range">
                    <option value="today">Today</option>
                    <option value="86400">Last 24 hours</option>
                    <option value="604800">Last 7 days</option>
                    <option value="2592000">Last 30 days</option>
                    <option value="7776000">Last 90 days</option>
                    <option value="31536000">Last year</option>
                    <option value="custom">Custom range</option>
                </select>
            </div>

            <div class="ws-history-field">
                <label for="ws-rain-resolution">Resolution</label>
                <select id="ws-rain-resolution">
                    <option value="auto">Automatic</option>
                    <option value="hourly">Hourly</option>
                    <option value="daily">Daily</option>
                </select>
            </div>

            <div id="ws-rain-custom" hidden>
                <div class="ws-history-field">
                    <label for="ws-rain-from">From</label>
                    <input id="ws-rain-from" type="date">
                </div>

                <div class="ws-history-field">
                    <label for="ws-rain-to">To</label>
                    <input id="ws-rain-to" type="date">
                </div>
            </div>

            <button id="ws-rain-load" type="button">
                Load rainfall history
            </button>

        </div>

        <div class="ws-history-statistics">

            <div class="ws-panel ws-history-stat">
                <span>Traditional accumulation</span>
                <strong id="ws-rain-traditional-total">--</strong>
                <span id="ws-rain-traditional-coverage">--</span>
            </div>

            <div class="ws-panel ws-history-stat">
                <span>Piezoelectric accumulation</span>
                <strong id="ws-rain-piezo-total">--</strong>
                <span id="ws-rain-piezo-coverage">--</span>
            </div>

            <div class="ws-panel ws-history-stat">
                <span>Traditional maximum rate</span>
                <strong id="ws-rain-traditional-rate">--</strong>
            </div>

            <div class="ws-panel ws-history-stat">
                <span>Piezoelectric maximum rate</span>
                <strong id="ws-rain-piezo-rate">--</strong>
            </div>

        </div>

        <div id="ws-rain-status" role="status">
            Select a date range to load rainfall history.
        </div>

        <div class="ws-panel ws-rain-chart-panel">

            <h3>Rainfall accumulation</h3>

            <div id="ws-rain-accumulation-chart"
                 class="ws-rain-chart"></div>

            <div class="ws-rain-legend">
                <span class="ws-rain-key ws-rain-traditional"></span>
                Traditional
                <span class="ws-rain-key ws-rain-piezo"></span>
                Piezoelectric
                <span class="ws-rain-key ws-rain-incomplete"></span>
                Incomplete period
            </div>

        </div>

        <div class="ws-panel ws-rain-chart-panel">

            <h3>Maximum observed rainfall intensity</h3>

            <div id="ws-rain-intensity-chart"
                 class="ws-rain-chart"></div>

            <div class="ws-rain-legend">
                <span class="ws-rain-key ws-rain-traditional"></span>
                Traditional
                <span class="ws-rain-key ws-rain-piezo"></span>
                Piezoelectric
            </div>

        </div>

        <p id="ws-rain-information"></p>

    </section>

    <section id="ws-extra-section" hidden>

            <h2 data-ws-page="sensors" data-ws-section="extra">Additional environmental sensors</h2>
<div data-ws-page="sensors" id="ws-extra-sensors" class="ws-grid"></div>
        </section>

        <section id="ws-lightning-section" hidden>

            <h2 data-ws-page="live" data-ws-section="lightning">Lightning detection</h2>
<div data-ws-page="live" class="ws-grid">

                <div class="ws-card">
                    <span class="ws-label">Strike count</span>
                    <strong id="ws-lightning-count">--</strong>
                    <small>Gateway reported count</small>
                </div>

                <div class="ws-card">
                    <span class="ws-label">Last strike distance</span>
                    <strong id="ws-lightning-distance">--</strong>
                    <small>Last detected lightning</small>
                </div>

                <div class="ws-card">
                    <span class="ws-label">Last detected strike</span>
                    <strong id="ws-lightning-date">--</strong>
                    <small>Gateway local time</small>
                </div>

            </div>

        </section>

    </div>

    <h2 data-ws-page="sensors" data-ws-section="health">Sensor health</h2>
<div data-ws-page="sensors" class="ws-panel">

        <div class="ws-sensor-summary">
            <strong id="ws-sensor-count">Detecting sensors...</strong>
            <span id="ws-sensor-status"></span>
        </div>

        <div class="ws-progress">
            <div id="ws-progress-fill"></div>
        </div>

        <div class="ws-table-wrapper">
            <table class="ws-sensor-table">
                <thead>
                    <tr>
                        <th>Sensor</th>
                        <th>Model</th>
                        <th>RSSI</th><th>Signal</th><th>Battery code</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="ws-sensor-table"></tbody>
            </table>
        </div>

    </div>


    <section data-ws-page="history" hidden>

        <h2>Historical data</h2>

        <div class="ws-panel ws-history-controls">

            <div class="ws-history-field">
                <label for="ws-history-source">Data source</label>
                <select id="ws-history-source">
                    <option value="station">Main weather station</option>
                </select>
            </div>

            <div class="ws-history-field">
                <label for="ws-history-metric">Measurement</label>
                <select id="ws-history-metric">
                    <optgroup label="Temperature">
                        <option value="outdoor_temp">Outdoor temperature</option>
                        <option value="indoor_temp">Indoor temperature</option>
                        <option value="feels_like">Feels like</option>
                        <option value="dew_point">Dew point</option>
                    </optgroup>
                    <optgroup label="Humidity">
                        <option value="outdoor_humidity">Outdoor humidity</option>
                        <option value="indoor_humidity">Indoor humidity</option>
                        <option value="vpd">Vapour pressure deficit</option>
                    </optgroup>
                    <optgroup label="Atmospheric pressure">
                        <option value="pressure_relative">Relative pressure</option>
                        <option value="pressure_absolute">Absolute pressure</option>
                    </optgroup>
                    <optgroup label="Wind">
                        <option value="wind_speed">Wind speed</option>
                        <option value="wind_gust">Wind gust</option>
                    </optgroup>
                    <optgroup label="Solar and UV">
                        <option value="solar_radiation">Solar radiation</option>
                        <option value="uv_index">UV index</option>
                    </optgroup>
                </select>
            </div>

            <div class="ws-history-field">
                <label for="ws-history-range">Date range</label>
                <select id="ws-history-range">
                    <option value="86400">Last 24 hours</option>
                    <option value="604800">Last 7 days</option>
                    <option value="2592000">Last 30 days</option>
                    <option value="7776000">Last 90 days</option>
                    <option value="31536000">Last year</option>
                    <option value="custom">Custom dates</option>
                </select>
            </div>

            <div id="ws-history-custom" hidden>
                <div class="ws-history-field">
                    <label for="ws-history-from">From</label>
                    <input id="ws-history-from" type="date">
                </div>
                <div class="ws-history-field">
                    <label for="ws-history-to">To</label>
                    <input id="ws-history-to" type="date">
                </div>
            </div>

            <button id="ws-history-load" type="button">
                Update graph
            </button>

        </div>

        <div class="ws-history-statistics">

            <div class="ws-panel ws-history-stat">
                <span>Minimum</span>
                <strong id="ws-history-min">--</strong>
            </div>

            <div class="ws-panel ws-history-stat">
                <span id="ws-history-avg-label">Average</span>
                <strong id="ws-history-avg">--</strong>
            </div>

            <div class="ws-panel ws-history-stat">
                <span>Maximum</span>
                <strong id="ws-history-max">--</strong>
            </div>

            <div class="ws-panel ws-history-stat">
                <span>Recorded samples</span>
                <strong id="ws-history-count">--</strong>
            </div>

        </div>

        <div class="ws-panel ws-history-chart-panel">

            <h3 id="ws-history-title">Outdoor temperature</h3>

            <div id="ws-history-status" role="status">
                Waiting for historical data...
            </div>

            <div id="ws-history-chart"></div>

            <div id="ws-history-tooltip" hidden></div>

            <div class="ws-history-legend">
                <span class="ws-history-legend-line"></span>
                <span id="ws-history-legend-label">Average reading</span>
                <span class="ws-history-legend-band"></span>
                Minimum / maximum range
            </div>

            <p id="ws-history-resolution"></p>

        </div>

    </section>

    <section data-ws-page="reports" id="ws-reports" hidden>

        <h2>Weather reports</h2>

        <p class="ws-report-description">
            Explore recorded weather statistics and historical
            conditions at your weather station.
        </p>

        <div class="ws-panel ws-report-controls">

            <div class="ws-report-tabs"
                 aria-label="Report type">

                <button type="button"
                        class="ws-report-tab active"
                        id="ws-report-tab-daily"
                        aria-controls="ws-report-daily-view"
                        aria-pressed="true">
                    Daily
                </button>

                <button type="button"
                        class="ws-report-tab"
                        id="ws-report-tab-monthly"
                        aria-controls="ws-report-monthly-view"
                        aria-pressed="false">
                    Monthly
                </button>

                <button type="button"
                        class="ws-report-tab"
                        id="ws-report-tab-seasonal"
                        aria-controls="ws-report-seasonal-view"
                        aria-pressed="false">
                    Seasonal
                </button>

                <button type="button"
                        class="ws-report-tab"
                        id="ws-report-tab-annual"
                        aria-controls="ws-report-annual-view"
                        aria-pressed="false">
                    Annual
                </button>

            </div>

            <div id="ws-report-daily-controls">

            <div class="ws-report-date-controls">

                <button type="button"
                        id="ws-report-previous"
                        aria-label="Previous day">
                    &#8249;
                </button>

                <label for="ws-report-date">
                    Report date
                </label>

                <input type="date"
                       id="ws-report-date">

                <button type="button"
                        id="ws-report-next"
                        aria-label="Next day">
                    &#8250;
                </button>

                <button type="button"
                        id="ws-report-today">
                    Today
                </button>

                <button type="button"
                        id="ws-report-load">
                    Load report
                </button>

            </div>

            <p id="ws-report-status"
               role="status"
               aria-live="polite">
                Select a date to view its weather report.
            </p>

            </div>

            <div id="ws-report-monthly-controls" hidden>

                <div class="ws-report-date-controls">

                    <button type="button"
                            id="ws-monthly-previous"
                            aria-label="Previous month">
                        &#8249;
                    </button>

                    <label for="ws-monthly-month">
                        Report month
                    </label>

                    <input type="month"
                           id="ws-monthly-month">

                    <button type="button"
                            id="ws-monthly-next"
                            aria-label="Next month">
                        &#8250;
                    </button>

                    <button type="button"
                            id="ws-monthly-current">
                        Current month
                    </button>

                    <button type="button"
                            id="ws-monthly-load">
                        Load report
                    </button>

                </div>

                <p id="ws-monthly-status"
                   role="status"
                   aria-live="polite">
                    Select a month to view its weather report.
                </p>

            </div>

            <?php require __DIR__ . '/seasonal-controls.php'; ?>
            <?php require __DIR__ . '/annual-controls.php'; ?>

        </div>

        <div id="ws-report-daily-view">

        <div id="ws-report-content" hidden>

            <div class="ws-panel ws-report-coverage">

                <div class="ws-report-heading">
                    <h3>Recording coverage</h3>
                    <span id="ws-report-day-status">--</span>
                </div>

                <div class="ws-report-coverage-value"
                     id="ws-report-coverage-value">
                    --
                </div>

                <progress id="ws-report-coverage-bar"
                          aria-label="Full-day recording coverage"
                          max="100"
                          value="0">
                </progress>

                <p id="ws-report-coverage-detail">--</p>

                <p id="ws-report-coverage-warning"
                   class="ws-report-warning"
                   hidden>
                </p>

            </div>

            <h3>Daily weather summary</h3>

            <div id="ws-report-summary"
                 class="ws-report-grid">
            </div>

            <h3>Rainfall statistics</h3>

            <div id="ws-report-rainfall"
                 class="ws-report-grid">
            </div>

            <h3>Solar radiation and weather events</h3>

            <div id="ws-report-events"
                 class="ws-report-grid">
            </div>

            <div class="ws-panel ws-report-details">

                <h3>Detailed measurement statistics</h3>

                <div class="ws-report-table-wrapper">

                    <table class="ws-report-table">

                        <thead>
                            <tr>
                                <th>Measurement</th>
                                <th>Minimum</th>
                                <th>Time</th>
                                <th>Average</th>
                                <th>Maximum</th>
                                <th>Time</th>
                                <th>Samples</th>
                                <th>Coverage</th>
                            </tr>
                        </thead>

                        <tbody id="ws-report-measurements">
                        </tbody>

                    </table>

                </div>

            </div>

            <div class="ws-panel ws-report-notes">

                <h3>About this report</h3>

                <p id="ws-report-timezone">--</p>

                <p>
                    Statistics are calculated from recorded
                    five-minute observations. Short-lived
                    weather extremes may occur between samples.
                </p>

                <p>
                    Rainfall totals represent known accumulation.
                    Missing or uncertain intervals may result
                    in incomplete totals.
                </p>

                <p>
                    Solar irradiation is estimated from recorded
                    solar radiation samples and does not
                    extrapolate missing observations.
                </p>

            </div>

        </div>


        </div>

        <div id="ws-report-monthly-view" hidden>

            <div id="ws-monthly-content" hidden>

                <div class="ws-panel ws-report-coverage">

                    <div class="ws-report-heading">
                        <h3>Recording coverage</h3>
                        <span id="ws-monthly-period-status">--</span>
                    </div>

                    <div class="ws-monthly-coverage-value"
                         id="ws-monthly-coverage-value">--</div>

                    <progress id="ws-monthly-coverage-bar"
                              aria-label="Full-month recording coverage"
                              max="100"
                              value="0">
                    </progress>

                    <p id="ws-monthly-coverage-detail">--</p>

                    <p id="ws-monthly-coverage-warning"
                       class="ws-report-warning"
                       hidden></p>

                </div>

                <h3>Monthly weather summary</h3>

                <div id="ws-monthly-summary"
                     class="ws-report-grid"></div>

                <div class="ws-panel ws-monthly-chart-panel">

                    <h3>Daily outdoor temperatures</h3>

                    <div id="ws-monthly-temperature-chart"
                         class="ws-monthly-chart"></div>

                    <p class="ws-monthly-chart-note">
                        Recorded daily minimum, average and maximum
                        temperatures. Missing observations are not
                        interpolated.
                    </p>

                </div>

                <h3>Monthly rainfall statistics</h3>

                <div id="ws-monthly-rainfall"
                     class="ws-report-grid"></div>

                <div class="ws-panel ws-monthly-chart-panel">

                    <h3>Daily rainfall comparison</h3>

                    <div id="ws-monthly-rainfall-chart"
                         class="ws-monthly-chart"></div>

                    <p class="ws-monthly-chart-note">
                        Traditional and piezoelectric rainfall
                        accumulation. Partial records may
                        underestimate daily rainfall.
                    </p>

                </div>

                <h3>Solar radiation and weather events</h3>

                <div id="ws-monthly-events"
                     class="ws-report-grid"></div>

                <div class="ws-panel ws-report-details">

                    <h3>Daily breakdown</h3>

                    <p class="ws-monthly-chart-note">
                        Select a date to open its detailed daily report.
                    </p>

                    <div class="ws-report-table-wrapper">

                        <table class="ws-report-table">

                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Minimum temp.</th>
                                    <th>Average temp.</th>
                                    <th>Maximum temp.</th>
                                    <th>Humidity</th>
                                    <th>Average wind</th>
                                    <th>Maximum gust</th>
                                    <th>Traditional rain</th>
                                    <th>Piezo rain</th>
                                    <th>Solar energy</th>
                                    <th>Air frost</th>
                                    <th>Coverage</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody id="ws-monthly-days"></tbody>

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

                            <tbody id="ws-monthly-measurements"></tbody>

                        </table>

                    </div>

                </div>

                <div class="ws-panel ws-report-notes">

                    <h3>About this report</h3>

                    <p id="ws-monthly-timezone">--</p>

                    <p>
                        Monthly averages are weighted by the number
                        of recorded observations, rather than
                        averaging daily averages.
                    </p>

                    <p>
                        Rainfall totals represent known accumulation.
                        Rainfall spanning missing daily boundaries
                        may contribute to the monthly total without
                        being assigned to a particular day.
                    </p>

                    <p>
                        Missing observations are not treated as zero.
                        Dry days and frost-free days require
                        sufficient complete records.
                    </p>

                    <p>
                        Solar irradiation is estimated from recorded
                        five-minute observations without
                        extrapolating missing samples.
                    </p>

                </div>

            </div>

        </div>

        <?php require __DIR__ . '/seasonal.php'; ?>
        <?php require __DIR__ . '/annual.php'; ?>

    </section>


<section data-ws-page="settings" hidden>

    <h2>WeatherStation settings</h2>

    <div class="ws-panel ws-settings-panel">
        <h3>Gateway configuration</h3>
        <p>Configure your local Ecowitt gateway connection.</p>

        <label for="ws-setting-ip">Gateway IP address</label>

        <div class="ws-setting-row">
            <input id="ws-setting-ip"
                   type="text"
                   placeholder="192.168.1.100"
                   maxlength="15">

            <button id="ws-test-gateway" type="button">
                Test connection
            </button>
        </div>

        <p id="ws-test-result" role="status"></p>
    </div>

    <div class="ws-panel ws-settings-panel">
        <h3>Measurement units</h3>
        <p>Choose how measurements are displayed in WeatherStation.</p>

        <div class="ws-settings-grid">

            <label>
                Temperature
                <select id="ws-unit-temperature">
                    <option value="C">Celsius (°C)</option>
                    <option value="F">Fahrenheit (°F)</option>
                </select>
            </label>

            <label>
                Wind speed
                <select id="ws-unit-wind">
                    <option value="mph">Miles per hour</option>
                    <option value="km/h">Kilometres per hour</option>
                    <option value="m/s">Metres per second</option>
                    <option value="kn">Knots</option>
                </select>
            </label>

            <label>
                Rainfall
                <select id="ws-unit-rain">
                    <option value="mm">Millimetres</option>
                    <option value="in">Inches</option>
                </select>
            </label>

            <label>
                Atmospheric pressure
                <select id="ws-unit-pressure">
                    <option value="hPa">Hectopascals</option>
                    <option value="inHg">Inches of mercury</option>
                    <option value="kPa">Kilopascals</option>
                </select>
            </label>

            <label>
                Lightning distance
                <select id="ws-unit-distance">
                    <option value="mi">Miles</option>
                    <option value="km">Kilometres</option>
                </select>
            </label>

        </div>
    </div>

    <div class="ws-panel ws-settings-panel">
        <h3>Station timezone</h3>

        <p>Choose the local timezone of your weather station.
           This is used for daily rainfall aggregation and
           historical rainfall date ranges.</p>

        <div class="ws-settings-grid">
            <label>
                Timezone
                <select id="ws-setting-timezone">
                    <?php foreach (\DateTimeZone::listIdentifiers() as $timezone): ?>
                        <option value="<?php p($timezone); ?>">
                            <?php p($timezone); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <p>Daylight saving time is handled automatically.</p>
    </div>

    <div class="ws-panel ws-settings-panel">
        <h3>Station hemisphere</h3>

        <p>Choose the hemisphere in which your weather station
           is located. This determines the calendar months used
           for meteorological seasonal reports.</p>

        <div class="ws-settings-grid">
            <label>
                Hemisphere
                <select id="ws-setting-hemisphere">
                    <option value="north">
                        Northern Hemisphere
                    </option>
                    <option value="south">
                        Southern Hemisphere
                    </option>
                </select>
            </label>
        </div>

        <p>Northern winter and southern summer run from
           December to February. Changing this setting does
           not modify recorded weather observations.</p>
    </div>

    <div class="ws-panel ws-settings-panel">
        <h3>Custom sensor names</h3>
        <p>Give your registered sensors meaningful names.
           Leave a name empty to use the original gateway name.</p>

        <div class="ws-table-wrapper">
            <table class="ws-sensor-table">
                <thead>
                    <tr>
                        <th>Original name</th>
                        <th>Model</th>
                        <th>Sensor ID</th>
                        <th>Custom name</th>
                    </tr>
                </thead>
                <tbody id="ws-setting-sensors"></tbody>
            </table>
        </div>
    </div>

    <div class="ws-settings-actions">
        <button id="ws-save-settings"
                class="primary"
                type="button"
                disabled>
            Save settings
        </button>

        <span id="ws-settings-result" role="status"></span>
    </div>

</section>


<footer class="ws-footer">
        WeatherStation v<?php p($_['version']); ?> · Development
        · Automatic refresh every 30 seconds
    </footer>

</div>
</div>
