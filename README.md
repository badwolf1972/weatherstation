# PWS Monitor for Nextcloud

PWS Monitor (Personal Weather Station Monitor) is a native
Nextcloud application for monitoring your own weather station,
recording historical weather observations and analysing
environmental sensor data.

A compatible physical weather station and local gateway are
required. PWS Monitor is not a conventional weather forecast
application.

## Current version

0.5.3 — App Store preparation release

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
- Daily weather statistics and reports
- Monthly weather reports and daily breakdowns
- Meteorological seasonal weather reports
- Annual weather reports and monthly breakdowns
- Northern and Southern Hemisphere seasonal support
- Interactive report charts and drill-down navigation
- Temperature, humidity, pressure and wind statistics
- Estimated solar irradiation and frost statistics
- Wettest day and rainfall intensity statistics
- Wet, dry and unknown rainfall day classification
- Observation and rainfall coverage reporting
- Automatic gateway rainfall configuration discovery
- Historical rainfall configuration tracking
- Calendar-aware rainfall counter recovery
- Rainfall configuration and gateway change detection
- Optimised annual and seasonal report processing

## User permissions

All authenticated Nextcloud users with access to PWS Monitor
can view live weather, sensor readings, historical graphs,
rainfall statistics and weather reports.

Only Nextcloud administrators can change station settings
or test gateway connections. The gateway IP address is not
included in the configuration response for non-admin users.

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

## Weather reports

PWS Monitor provides daily, monthly, seasonal and annual
reports using locally recorded historical observations.

Reports include measurement statistics, rainfall totals,
maximum rainfall intensity, observation coverage, estimated
solar irradiation and frost information.

Meteorological seasons are calculated using the configured
station timezone and hemisphere.

Incomplete recording periods are identified explicitly.
Missing observations are not treated as zero measurements.

## Rainfall counter recovery

PWS Monitor discovers rainfall reset settings from compatible
Ecowitt gateways and maintains a history of observed configurations.

Daily, weekly, monthly and annual rainfall counters are compared
to recover rainfall accumulation across scheduled counter resets
where sufficient evidence is available.

Uncertain intervals, contradictory counter readings and gateway
configuration changes are identified rather than silently
inventing rainfall totals.

Historical intervals recorded before configuration discovery
may have reduced reset detection confidence.

Non-default gateway reset settings have been tested in software,
but their interpretation has not yet been verified across all
gateway models and firmware versions.

## Performance and testing

Version 0.5.0 includes optimised report generation and rainfall
calendar processing.

A synthetic leap-year benchmark using MariaDB contained:

- 105,409 weather observation records, including an end boundary
- 210,818 rainfall records
- 1,054,090 wireless sensor records
- 366 days of five-minute weather observations

Annual report generation improved from approximately 23.15
seconds to 11.49 seconds on the development server, a reduction
of approximately 50 percent.

Peak PHP memory usage was approximately 192 MiB.

Complete annual report output was verified as byte-for-byte
identical before and after the final calendar optimisations.

Automated testing includes 76 rainfall regression tests and
641,232 calendar equivalence comparisons across six timezone
and reset configurations.

Benchmark timings are hardware-dependent and were measured
using a synthetic UTC dataset.

## Privacy

PWS Monitor communicates directly with the weather station
gateway over the local network. No external weather service
or cloud account is required.

Historical observations are stored in the Nextcloud database.
Gateway settings and custom sensor names are stored within
Nextcloud's application configuration.

## Development roadmap

- Year-on-year weather comparisons
- Historical data export
- Extended weather station compatibility

## Development status

This application is under active development. Some features
are incomplete and the database structure may change in
future releases.

## Author

Martin Cooper

## Licence

GNU Affero General Public License v3.0 (AGPL-3.0-only).
