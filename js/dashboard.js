(() => {
    'use strict';

    let refreshing = false;
    let lastSensorRefresh = 0;
    let registeredSensors = [];
    let latestWeather = {};

    let preferences = {
        gateway_ip: '',
        units: {
            temperature: 'C',
            wind: 'mph',
            rain: 'mm',
            pressure: 'hPa',
            distance: 'mi'
        },
        sensor_names: {}
    };

    let settingsLoaded = false;
    let settingsDirty = false;

    function setText(id, value) {
        const element = document.getElementById(id);

        if (element) {
            element.textContent = value;
        }
    }

    function numeric(value) {
        if (value === null || value === undefined ||
            String(value).trim() === '') {
            return null;
        }

        const number = parseFloat(value);
        return Number.isFinite(number) ? number : null;
    }

    function format(value, unit = '', decimals = 1) {
        const number = numeric(value);

        return number === null
            ? '--'
            : number.toFixed(decimals) + unit;
    }

    function temperature(value, unit) {
        let number = numeric(value);

        if (number === null) {
            return '--';
        }

        const sourceUnit = String(unit || value).toUpperCase();

        if (sourceUnit.includes('F')) {
            number = (number - 32) * 5 / 9;
        } else if (!sourceUnit.includes('C')) {
            return '--';
        }

        if (preferences.units.temperature === 'F') {
            return (number * 9 / 5 + 32).toFixed(1) + ' °F';
        }

        return number.toFixed(1) + ' °C';
    }


    function measurement(value, kind, unit = '', rate = false) {
        const number = numeric(value);

        if (number === null) return '--';

        const source = (String(value) + ' ' + unit).toLowerCase();
        const target = preferences.units[kind];

        let base = number;
        let suffix = target;
        let decimals = 2;

        if (kind === 'wind') {
            if (/km\/h|km\/hr|kph/.test(source)) {
                base /= 1.609344;
            } else if (source.includes('m/s')) {
                base /= 0.44704;
            } else if (/\b(kn|kt|knot|knots)\b/.test(source)) {
                base /= 0.868976;
            } else if (!source.includes('mph')) {
                return String(value);
            }

            base *= {
                mph: 1,
                'km/h': 1.609344,
                'm/s': 0.44704,
                kn: 0.868976
            }[target];
        }

        if (kind === 'rain') {
            if (/\bin\b|inch/.test(source)) {
                base *= 25.4;
            } else if (!source.includes('mm')) {
                return String(value);
            }

            if (target === 'in') base /= 25.4;

            decimals = target === 'in' ? 3 : 1;

            if (rate || /\/h/i.test(source)) {
                suffix += '/h';
            }
        }

        if (kind === 'pressure') {
            if (source.includes('inhg')) {
                base *= 33.8638867;
            } else if (source.includes('kpa')) {
                base *= 10;
            } else if (!source.includes('hpa') &&
                       !source.includes('mbar')) {
                return String(value);
            }

            if (target === 'inHg') base /= 33.8638867;
            if (target === 'kPa') base /= 10;

            decimals = target === 'hPa' ? 1 : 2;
        }

        if (kind === 'distance') {
            if (source.includes('km')) {
                base /= 1.609344;
            } else if (!source.includes('mi')) {
                return String(value);
            }

            if (target === 'km') base *= 1.609344;

            decimals = 1;
        }

        return base.toFixed(decimals) + ' ' + suffix;
    }

    function measuredReading(item, kind, rate = false) {
        return measurement(item.val, kind, item.unit || '', rate);
    }


    function sensorName(sensor) {
        const id = String(sensor.id || '').toUpperCase();

        return preferences.sensor_names[id] ||
            sensor.name || 'Unknown sensor';
    }

    function channelName(model, channel) {
        const sensor = registeredSensors.find(item => {
            const match = String(item.name).match(/CH\s*(\d+)/i);

            return String(item.img).toLowerCase() === model &&
                match && match[1] === String(channel);
        });

        return sensor
            ? preferences.sensor_names[
                String(sensor.id).toUpperCase()
              ]
            : null;
    }

    function settingsMessage(id, message, success) {
        const element = document.getElementById(id);

        element.textContent = message;
        element.className = success
            ? 'ws-settings-success'
            : 'ws-settings-error';
    }

    function renderSettingsSensors() {
        if (!settingsLoaded || settingsDirty) return;

        const table = document.getElementById(
            'ws-setting-sensors'
        );

        table.replaceChildren();

        for (const sensor of registeredSensors) {
            const id = String(sensor.id || '').toUpperCase();
            const row = document.createElement('tr');

            for (const value of [
                sensor.name || 'Unknown sensor',
                String(sensor.img || '').toUpperCase(),
                id
            ]) {
                const cell = document.createElement('td');
                cell.textContent = value;
                row.appendChild(cell);
            }

            const cell = document.createElement('td');
            const input = document.createElement('input');

            input.type = 'text';
            input.maxLength = 80;
            input.dataset.sensorId = id;
            input.placeholder = sensor.name || '';
            input.value = preferences.sensor_names[id] || '';

            cell.appendChild(input);
            row.appendChild(cell);
            table.appendChild(row);
        }
    }

    async function loadSettings() {
        try {
            const result = await api('configuration');
            preferences = result.data;

            document.getElementById('ws-setting-ip').value =
                preferences.gateway_ip;

            document.getElementById('ws-setting-timezone').value =
                preferences.station_timezone || 'UTC';

            document.getElementById('ws-setting-hemisphere').value =
                preferences.station_hemisphere || 'north';

            for (const [key, value] of
                Object.entries(preferences.units)) {

                document.getElementById('ws-unit-' + key).value =
                    value;
            }

            settingsLoaded = true;
            settingsDirty = false;

            renderSettingsSensors();

            document.getElementById(
                'ws-save-settings'
            ).disabled = false;

            document.getElementById(
                'ws-test-gateway'
            ).disabled = false;

        } catch (error) {
            settingsMessage(
                'ws-settings-result',
                'Unable to load settings: ' + error.message,
                false
            );
        }
    }

    async function testGateway() {
        const button = document.getElementById(
            'ws-test-gateway'
        );

        button.disabled = true;

        setText('ws-test-result', 'Testing connection...');

        try {
            const result = await api('configuration/test', {
                gateway_ip: document.getElementById(
                    'ws-setting-ip'
                ).value.trim()
            });

            settingsMessage(
                'ws-test-result',
                'Connected: ' + result.data.version,
                true
            );

        } catch (error) {
            settingsMessage(
                'ws-test-result',
                'Connection failed: ' + error.message,
                false
            );

        } finally {
            button.disabled = false;
        }
    }

    async function saveSettings() {
        if (!settingsLoaded) return;

        const button = document.getElementById(
            'ws-save-settings'
        );

        button.disabled = true;

        const gateway_ip = document.getElementById(
            'ws-setting-ip'
        ).value.trim();

        const station_timezone = document.getElementById(
            'ws-setting-timezone'
        ).value;

        const station_hemisphere = document.getElementById(
            'ws-setting-hemisphere'
        ).value;

        const units = {};
        const sensor_names = {...preferences.sensor_names};

        for (const key of Object.keys(preferences.units)) {
            units[key] = document.getElementById(
                'ws-unit-' + key
            ).value;
        }

        document.querySelectorAll(
            '#ws-setting-sensors input[data-sensor-id]'
        ).forEach(input => {
            sensor_names[input.dataset.sensorId] =
                input.value.trim();
        });

        const controls = document.querySelectorAll(
            '[data-ws-page="settings"] input, ' +
            '[data-ws-page="settings"] select, ' +
            '[data-ws-page="settings"] button'
        );

        controls.forEach(control => {
            control.disabled = true;
        });

        try {
            if (gateway_ip !== preferences.gateway_ip) {
                await api('configuration/test', {gateway_ip});
            }

            const result = await api('configuration', {
                gateway_ip,
                units,
                sensor_names,
                station_timezone,
                station_hemisphere
            });

            preferences = result.data;
            settingsDirty = false;

            renderSettingsSensors();

            settingsMessage(
                'ws-settings-result',
                'Settings saved successfully.',
                true
            );

            updateWeather(latestWeather);
            updateExtendedWeather(latestWeather);
            updateSensors(registeredSensors);

            lastSensorRefresh = 0;
            refresh(true);

        } catch (error) {
            settingsMessage(
                'ws-settings-result',
                'Save failed: ' + error.message,
                false
            );

        } finally {
            controls.forEach(control => {
                control.disabled = false;
            });

            button.disabled = false;
        }
    }

    function initSettings() {
        const test = document.getElementById('ws-test-gateway');

        test.disabled = true;
        test.addEventListener('click', testGateway);

        document.getElementById('ws-save-settings')
            .addEventListener('click', saveSettings);

        const section = document.querySelector(
            '[data-ws-page="settings"]'
        );

        section.addEventListener('input', () => {
            settingsDirty = true;
        });

        section.addEventListener('change', () => {
            settingsDirty = true;
        });
    }

    function getReading(list, id) {
        if (!Array.isArray(list)) {
            return {};
        }

        return list.find(item =>
            String(item.id).toLowerCase() ===
            String(id).toLowerCase()
        ) || {};
    }

    function windDirection(value) {
        const degrees = numeric(value);

        if (degrees === null || degrees < 0 || degrees > 360) {
            return '--';
        }

        const directions = [
            'N', 'NNE', 'NE', 'ENE',
            'E', 'ESE', 'SE', 'SSE',
            'S', 'SSW', 'SW', 'WSW',
            'W', 'WNW', 'NW', 'NNW'
        ];

        const index = Math.round(degrees / 22.5) % 16;

        return directions[index] + ' ' + degrees.toFixed(0) + '°';
    }

    async function api(endpoint, payload = null) {
        const response = await fetch(
            OC.generateUrl('/apps/weatherstation/api/' + endpoint),
            {
                credentials: 'same-origin',
                cache: 'no-store',
                method: payload === null ? 'GET' : 'POST',
                body: payload === null
                    ? undefined : JSON.stringify(payload),
                headers: {
                    requesttoken: OC.requestToken,
                    'Content-Type': 'application/json',
                    Accept: 'application/json'
                }
            }
        );

        if (!response.ok) {
            throw new Error('HTTP ' + response.status);
        }

        const result = await response.json();

        if (!result.success) {
            throw new Error(result.error || 'Gateway request failed');
        }

        return result;
    }

    function connectionStatus(online, message) {
        const dot = document.getElementById('ws-status-dot');

        dot.className = 'ws-dot ' + (online ? 'online' : 'offline');

        setText('ws-status', message);
    }


    function createSensorCard(container, label, value, detail) {
        const card = document.createElement('div');
        card.className = 'ws-card';

        const title = document.createElement('span');
        title.className = 'ws-label';
        title.textContent = label;

        const reading = document.createElement('strong');
        reading.textContent = value;

        const description = document.createElement('small');
        description.textContent = detail;

        card.append(title, reading, description);
        container.appendChild(card);
    }

    function updateAdditionalSensors(data) {
        const container =
            document.getElementById('ws-extra-sensors');

        container.replaceChildren();

        const groups = [
            {
                key: 'ch_aisle',
                model: 'wh31',
                label: 'Temperature & humidity',
                detail: item =>
                    'Humidity: ' +
                    format(item.humidity, '%', 0)
            },
            {
                key: 'ch_temp',
                model: 'wh34',
                label: 'Temperature probe',
                detail: () => 'Temperature sensor'
            },
            {
                key: 'ch_soil',
                model: 'wh51',
                label: 'Soil moisture',
                detail: () => 'Soil sensor'
            },
            {
                key: 'ch_pm25',
                model: 'wh41',
                label: 'PM2.5',
                detail: item =>
                    '24-hour average: ' +
                    format(item.PM25_24H, ' µg/m³')
            }
        ];

        for (const group of groups) {
            const channels = new Map();

            for (const item of data[group.key] || []) {
                channels.set(String(item.channel), {
                    item,
                    offline: false
                });
            }

            for (const sensor of registeredSensors) {
                if (String(sensor.img).toLowerCase() !== group.model) {
                    continue;
                }

                const match =
                    String(sensor.name).match(/CH\s*(\d+)/i);

                if (!match) {
                    continue;
                }

                const channel = match[1];
                const existing = channels.get(channel);
                const rssi = numeric(sensor.rssi);

                channels.set(channel, {
                    item: existing?.item || {},
                    offline: rssi === null || rssi >= 0
                });
            }

            for (const [channel, entry] of channels) {
                const item = entry.item;

                let value;

                if (group.model === 'wh51') {
                    value = format(item.humidity, '%', 0);
                } else if (group.model === 'wh41') {
                    value = format(item.PM25, ' µg/m³');
                } else {
                    value = temperature(item.temp, item.unit);
                }

                const unavailable =
                    entry.offline || value === '--';

                createSensorCard(
                    container,
                    channelName(group.model, channel) || item.name ||
                        group.label + ' CH' + channel,
                    unavailable ? '--' : value,
                    unavailable
                        ? 'No current reading'
                        : group.detail(item)
                );
            }
        }

        document.getElementById('ws-extra-section').hidden =
            container.children.length === 0;
    }

    function updateExtendedWeather(data) {
        latestWeather = data;

        const common = data.common_list || [];
        const reading = id => getReading(common, id);

        const dew = reading('0x03');

        setText(
            'ws-dewpoint',
            temperature(dew.val, dew.unit)
        );

        setText('ws-vpd', reading('5').val || '--');
        setText('ws-max-gust', measuredReading(reading('0x19'), 'wind'));

        const pm = data.ch_pm25?.[0] || {};

        setText(
            'ws-pm-average',
            format(pm.PM25_24H, ' µg/m³')
        );

        setText(
            'ws-aqi',
            'AQI: ' + format(pm.PM25_RealAQI, '', 0)
        );

        const degrees = numeric(reading('0x0A').val);
        const needle =
            document.getElementById('ws-compass-needle');

        const validDirection =
            degrees !== null && degrees >= 0 && degrees <= 360;

        needle.style.visibility =
            validDirection ? 'visible' : 'hidden';

        if (validDirection) {
            needle.setAttribute(
                'transform',
                'rotate(' + degrees + ' 100 100)'
            );
        }

        setText(
            'ws-compass-direction',
            windDirection(degrees)
        );

        setText(
            'ws-compass-speed',
            'Speed: ' + (measuredReading(reading('0x0B'), 'wind'))
        );

        setText(
            'ws-compass-gust',
            'Gust: ' + (measuredReading(reading('0x0C'), 'wind'))
        );

        const rainTable =
            document.getElementById('ws-rain-statistics');

        rainTable.replaceChildren();

        const periods = [
            ['Rain rate', '0x0E'],
            ['Today', '0x10'],
            ['This week', '0x11'],
            ['This month', '0x12'],
            ['This year', '0x13']
        ];

        for (const [label, id] of periods) {
            const row = document.createElement('tr');

            const values = [
                label,
                measuredReading(getReading(data.rain, id), 'rain', id === '0x0E'),
                measuredReading(getReading(data.piezoRain, id), 'rain', id === '0x0E')
            ];

            for (const value of values) {
                const cell = document.createElement('td');
                cell.textContent = value;
                row.appendChild(cell);
            }

            rainTable.appendChild(row);
        }

        const lightning = data.lightning?.[0];

        document.getElementById('ws-lightning-section').hidden =
            !lightning;

        if (lightning) {
            setText(
                'ws-lightning-count',
                format(lightning.count, '', 0)
            );

            setText(
                'ws-lightning-distance',
                measurement(lightning.distance, 'distance')
            );

            setText(
                'ws-lightning-date',
                lightning.date
                    ? lightning.date.replace('T', ' ')
                    : '--'
            );
        }

        updateAdditionalSensors(data);
    }

    function updateWeather(data) {
        const common = data.common_list || [];

        const reading = id => getReading(common, id);

        const outdoor = reading('0x02');
        const feelsLike = reading('3');

        setText(
            'ws-temperature',
            temperature(outdoor.val, outdoor.unit)
        );

        setText(
            'ws-humidity',
            format(reading('0x07').val, '%', 0)
        );

        setText(
            'ws-feelslike',
            temperature(feelsLike.val, feelsLike.unit)
        );

        setText('ws-wind', measuredReading(reading('0x0B'), 'wind'));

        setText(
            'ws-gust',
            'Gust: ' + (measuredReading(reading('0x0C'), 'wind'))
        );

        setText(
            'ws-direction',
            windDirection(reading('0x0A').val)
        );

        setText('ws-solar', reading('0x15').val || '--');

        setText(
            'ws-uv',
            format(reading('0x17').val, '', 0)
        );

        const indoor = data.wh25?.[0] || {};

        setText(
            'ws-indoor-temp',
            temperature(indoor.intemp, indoor.unit)
        );

        setText(
            'ws-indoor-humidity',
            format(indoor.inhumi, '%', 0)
        );

        setText('ws-pressure', measurement(indoor.rel, 'pressure'));

        setText(
            'ws-absolute',
            'Absolute: ' + (measurement(indoor.abs, 'pressure'))
        );

        const rain = data.rain || [];
        const piezo = data.piezoRain || [];

        setText(
            'ws-rain',
            measuredReading(getReading(rain, '0x10'), 'rain', false)
        );

        setText(
            'ws-rain-rate',
            'Rain rate: ' +
            (measuredReading(getReading(rain, '0x0E'), 'rain', true))
        );

        setText(
            'ws-piezo',
            measuredReading(getReading(piezo, '0x10'), 'rain', false)
        );

        setText(
            'ws-piezo-rate',
            'Rain rate: ' +
            (measuredReading(getReading(piezo, '0x0E'), 'rain', true))
        );

        const pm = data.ch_pm25?.[0] || {};
        const soil = data.ch_soil?.[0] || {};

        setText('ws-pm25', format(pm.PM25, ' µg/m³'));
        setText('ws-soil', format(soil.humidity, '%', 0));
    }

    function updateSensors(sensors) {
        registeredSensors = sensors;
        renderSettingsSensors();
        updateAdditionalSensors(latestWeather);
        const table = document.getElementById('ws-sensor-table');

        table.replaceChildren();

        let online = 0;

        for (const sensor of sensors) {
            const rssi = numeric(sensor.rssi);
            const active = rssi !== null && rssi < 0;

            if (active) {
                online++;
            }

            const row = document.createElement('tr');

            const values = [
                sensorName(sensor),
                String(sensor.img || '--').toUpperCase(),
                active ? rssi + ' dBm' : '--',
                active ? sensor.signal : null,
                active && String(sensor.batt) !== '9'
                    ? (sensor.batt ?? '--')
                    : '--',
                active ? 'Online' : 'No signal'
            ];

            values.forEach((value, index) => {
                const cell = document.createElement('td');

                if (index === 3) {
                    const level = numeric(value);
                    const bars = document.createElement('span');
                    bars.className = 'ws-signal-bars';

                    bars.title = level === null
                        ? 'Signal unavailable'
                        : 'Gateway signal: ' + level + '/4';

                    for (let i = 1; i <= 4; i++) {
                        const bar = document.createElement('i');
                        bar.style.height = (i * 4 + 3) + 'px';

                        if (level !== null && i <= level) {
                            bar.className = 'active';
                        }

                        bars.appendChild(bar);
                    }

                    cell.appendChild(bars);
                } else {
                    cell.textContent = value;
                }

                if (index === 5) {
                    cell.className = active
                        ? 'ws-online'
                        : 'ws-offline';
                }

                row.appendChild(cell);
            });

            table.appendChild(row);
        }

        setText(
            'ws-sensor-count',
            sensors.length + ' registered sensors'
        );

        setText(
            'ws-sensor-status',
            online + ' of ' + sensors.length + ' receiving signals'
        );

        const percent = sensors.length
            ? online / sensors.length * 100
            : 0;

        document.getElementById('ws-progress-fill').style.width =
            percent + '%';
    }

    async function refresh(force = false) {
        if (refreshing) {
            return;
        }

        refreshing = true;

        const button = document.getElementById('ws-refresh');
        button.disabled = true;

        try {
            const result = await api('live');

            updateWeather(result.data);
            updateExtendedWeather(result.data);

            connectionStatus(true, 'Gateway connected');

            setText(
                'ws-updated',
                'Last updated: ' +
                new Date(result.timestamp * 1000).toLocaleTimeString()
            );

            if (force || Date.now() - lastSensorRefresh >= 120000) {
                const results = await Promise.allSettled([
                    api('gateway'),
                    api('sensors')
                ]);

                if (results[0].status === 'fulfilled') {
                    const gateway = results[0].value.data;

                    setText(
                        'ws-firmware',
                        gateway.version || 'Ecowitt gateway'
                    );
                } else {
                    setText('ws-firmware', 'Firmware unavailable');
                }

                if (results[1].status === 'fulfilled') {
                    updateSensors(results[1].value.data);
                    lastSensorRefresh = Date.now();
                } else {
                    setText(
                        'ws-sensor-status',
                        'Sensor status update failed'
                    );
                }
            }

        } catch (error) {
            connectionStatus(
                false,
                'Update failed: ' + error.message
            );

            console.error('WeatherStation:', error);

        } finally {
            refreshing = false;
            button.disabled = false;
        }
    }

    async function init() {
        if (!document.getElementById('weatherstation-dashboard')) {
            return;
        }

        document.getElementById('ws-refresh')
            .addEventListener('click', () => refresh(true));

        initSettings();
        await loadSettings();
        refresh(true);

        window.setInterval(() => {
            if (!document.hidden) {
                refresh();
            }
        }, 30000);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

/* WeatherStation section navigation */

(() => {
    'use strict';

    function initNavigation() {
        const navigation =
            document.getElementById('ws-navigation');

        const dashboard =
            document.getElementById('weatherstation-dashboard');

        if (!navigation || !dashboard) {
            return;
        }

        const buttons =
            navigation.querySelectorAll('[data-ws-target]');

        const sections =
            dashboard.querySelectorAll('[data-ws-page]');

        function selectPage(page) {
            buttons.forEach(button => {
                const active = button.dataset.wsTarget === page;

                button.classList.toggle('active', active);

                if (active) {
                    button.setAttribute('aria-current', 'page');
                } else {
                    button.removeAttribute('aria-current');
                }
            });

            sections.forEach(section => {
                const active = section.dataset.wsPage === page;

                section.classList.toggle(
                    'ws-page-inactive',
                    !active
                );

                if (section.classList.contains('ws-placeholder')) {
                    section.hidden = !active;
                }

                if (['history', 'reports', 'settings'].includes(
                    section.dataset.wsPage
                )) {
                    section.hidden = !active;
                }
            });

            dashboard.scrollTop = 0;
        }

        buttons.forEach(button => {
            button.addEventListener('click', () => {
                selectPage(button.dataset.wsTarget);
            });
        });

        selectPage('dashboard');
    }

    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded',
            initNavigation
        );
    } else {
        initNavigation();
    }
})();
