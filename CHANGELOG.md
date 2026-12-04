# Changelog

## [0.4.0] - 2026-12-04

### Added

- Historical rainfall accumulation graphs.
- Historical rainfall intensity graphs.
- Hourly and daily rainfall aggregation.
- Traditional and piezoelectric rainfall comparison.
- Rainfall totals and maximum intensity statistics.
- Rainfall data coverage reporting.
- Rainfall counter reset and recording gap detection.
- Configurable weather station timezone.
- Timezone-aware daily rainfall aggregation.
- Daylight saving time handling for daily rainfall totals.
- Historical wireless sensor discovery and selection.
- Historical temperature and humidity graphs for wireless sensors.
- Historical soil moisture graphs.
- Historical PM2.5, average PM2.5 and AQI graphs.
- Historical RSSI signal strength graphs.
- Historical battery status code graphs.
- Gateway-observed sensor availability graphs.
- Dynamic graph legends for battery status measurements.

### Improved

- Historical sensor identification using physical sensor IDs.
- Support for custom sensor names in historical graphs.
- Missing-data handling for offline wireless sensors.
- Integer graph scaling for battery status codes.
- Stepped graph rendering for battery status changes.
- Rainfall graph axis scaling and measurement precision.
- Historical rainfall measurement unit conversion.

### Compatibility

- Existing historical observations remain compatible.
- No additional database tables or external services required.
- Developed and tested using the Ecowitt GW1100 gateway.

## [0.3.0] - 2026-12-04

### Added

- Interactive historical weather graphs.
- Historical data API with validated date ranges.
- Support for 13 historical weather measurements.
- Automatic time-based data aggregation.
- Date range selection from 24 hours to one year.
- Custom historical date ranges.
- Minimum, maximum and average statistics.
- Interactive graph crosshairs and tooltips.
- Minimum and maximum range shading.
- Historical graph measurement unit preferences.
- Native SVG graph rendering without external dependencies.
- Automatic application version display.

### Improved

- Responsive historical graph layout.
- Wind speed and vapour pressure deficit display precision.
- Graph scaling for non-negative measurements.
- Relative humidity axis limits.
- Explicit graph gaps for missing observations.

## [0.2.0] - 2026-12-03

### Added

- Native historical weather database.
- Automatic background weather collection.
- Standardised measurement storage.
- Traditional and piezoelectric rainfall history.
- Additional wireless sensor history.
- Sensor battery and signal history.
- Database transaction protection.
- Duplicate observation prevention.

### Fixed

- Background job scheduling interval for five-minute cron cycles.

## [0.1.0] - 2026-12-03

### Added

- Initial WeatherStation application.
- Ecowitt gateway communication.
- Live weather dashboard.
- Dedicated live weather, rainfall and sensor pages.
- Gateway configuration and connection testing.
- Configurable measurement units.
- Custom wireless sensor names.
- Sensor health monitoring.
- Navigation for future history and reporting features.
