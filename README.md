# WeatherStation for Nextcloud

WeatherStation is a native Nextcloud application for monitoring
personal weather stations, recording historical weather observations
and analysing environmental sensor data.

## Current version

0.2.0 — Early development release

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

## Requirements

- Nextcloud 35
- Compatible Ecowitt gateway with local HTTP API
- Network connectivity between Nextcloud and the gateway
- Nextcloud background jobs configured to use cron
- Recommended cron frequency: every five minutes

Currently developed and tested using the Ecowitt GW1100 gateway.

## Privacy

WeatherStation communicates directly with the weather station
gateway over the local network. No external weather service
or cloud account is required.

Historical observations are stored in the Nextcloud database.
Gateway settings and custom sensor names are stored within
Nextcloud's application configuration.

## Development roadmap

- Historical weather graphs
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
