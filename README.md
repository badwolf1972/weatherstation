# WeatherStation for Nextcloud

WeatherStation is a native Nextcloud application for monitoring
personal weather stations, recording historical weather observations
and analysing environmental sensor data.

## Current version

0.4.0 — Development release

## Features

- Live weather dashboard
- Direct local communication with Ecowitt gateways
- Outdoor and indoor weather measurements
- Wind speed, direction and gust monitoring
- Traditional and piezoelectric rainfall monitoring
- Solar radiation and UV monitoring
- Lightning detection
- Additional temperature and humidity sensors
- Soil moisture and PM2.5 monitoring
- Wireless sensor battery and signal monitoring
- Custom sensor names
- Configurable measurement units
- Gateway connection testing
- Automatic historical data collection
- Native Nextcloud database storage
- Duplicate observation prevention
- Interactive historical weather graphs
- Historical graphs for 13 main weather measurements
- Historical wireless sensor graphs
- Historical RSSI and battery status monitoring
- Gateway-observed sensor availability graphs
- Hourly and daily rainfall accumulation graphs
- Historical rainfall intensity graphs
- Traditional and piezoelectric rainfall comparison
- Rainfall data coverage and missing-data detection
- Configurable weather station timezone
- Custom historical date ranges
- Automatic historical data aggregation
- Interactive graph tooltips and crosshairs
- Minimum, maximum and average statistics
- Native SVG graphs without external dependencies

## Requirements

- Nextcloud 35
- Compatible Ecowitt gateway with local HTTP API
- Network connectivity between Nextcloud and the gateway
- Nextcloud background jobs configured to use cron
- Recommended cron frequency: every five minutes

Currently developed and tested using the Ecowitt GW1100 gateway.
Compatibility with other gateway models has not yet been verified.

No RTL-SDR receiver, InfluxDB installation or Ecowitt cloud
account is required.

## Historical data and sensor diagnostics

Historical observations are collected through Nextcloud's
background jobs, with a target interval of five minutes.

Missing observations are displayed as gaps rather than
invented measurements.

Rainfall history includes coverage information to help
identify incomplete recording periods and counter resets.

Battery status graphs display raw gateway-reported codes,
not battery percentages or measured voltages.

Sensor availability represents the proportion of recorded
observations in which the gateway reported a sensor signal.
It does not measure continuous uptime or packet delivery rates.

## Privacy

WeatherStation communicates directly with the weather station
gateway over the local network. No external weather service
or cloud account is required.

Historical observations are stored in the Nextcloud database.
Gateway settings and custom sensor names are stored within
Nextcloud's application configuration.

## Development roadmap

- Daily, monthly and annual statistics
- Year-on-year weather comparisons
- Seasonal weather reports
- InfluxDB integration
- Historical data export
- Extended weather station compatibility

## Development status

This application is under active development. Some features
are incomplete and the database structure may change in
future releases.

## Author

Martin Cooper

## Licence

GNU Affero General Public License v3.0 (AGPL-3.0).
