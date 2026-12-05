# Changelog

## [0.5.3] - 2026-12-05

### Added

- PWS Monitor promotional image for the Nextcloud App Store.
- Optimised thumbnail for application previews.
- Permanent, commit-pinned promotional image URLs.
- GitHub website, repository and issue tracker metadata.

### Changed

- Updated licence metadata to AGPL-3.0-only.
- Prepared application metadata for App Store submission.

### Validation

- Validated metadata against the official Nextcloud XML schema.
- Verified public HTTPS accessibility of both promotional images.

### Compatibility

- No database schema changes.
- Existing historical observations and settings are preserved.
- No changes to application functionality or permissions.
- No additional dependencies.

## [0.5.2] - 2026-12-05

### Changed

- Renamed WeatherStation to PWS Monitor
  (Personal Weather Station Monitor).
- Updated Nextcloud application and navigation names.
- Updated dashboard, sidebar, settings and footer branding.
- Clarified physical weather station and gateway requirements.
- Updated application description and documentation.

### Compatibility

- Internal application ID remains weatherstation.
- Existing installations and settings remain compatible.
- Existing historical observations are preserved.
- No database schema changes.
- No changes to application functionality or permissions.
- No additional dependencies.

## [0.5.1] - 2026-12-05

### Fixed

- Weather data access for non-admin Nextcloud users.
- Historical weather and wireless sensor graph permissions.
- Historical rainfall graph permissions.
- Daily, monthly, seasonal and annual report permissions.
- Read-only access to shared display preferences.

### Security

- Settings navigation is restricted to administrators.
- Configuration changes remain administrator-only.
- Gateway connection testing remains administrator-only.
- Gateway IP addresses are withheld from non-admin
  configuration API responses.
- Server-side permissions verified using a normal user account.

### Compatibility

- No database schema changes.
- Existing historical observations are preserved.
- No changes to weather calculations or reporting engines.
- No additional dependencies.

## [0.5.0] - 2026-12-04

### Added

- Daily weather statistics and reports.
- Monthly weather reports with daily breakdowns.
- Meteorological seasonal weather reports.
- Annual weather reports with monthly breakdowns.
- Northern and Southern Hemisphere seasonal support.
- Interactive report charts and drill-down navigation.
- Observation coverage and completeness statistics.
- Estimated solar irradiation statistics.
- Frost and frost-free day statistics.
- Wind direction statistics using vector averaging.
- Wettest day and maximum rainfall intensity statistics.
- Wet, dry and unknown rainfall day classification.
- Automatic gateway rainfall configuration discovery.
- Persistent historical rainfall configuration tracking.
- Automatic rainfall configuration reconfirmation.
- Calendar-aware rainfall counter reset detection.
- Multi-counter rainfall recovery.
- Gateway replacement and configuration change detection.
- Automated rainfall regression and calendar equivalence tests.
- Full-year synthetic rainfall benchmark tests.

### Improved

- Daily statistics reuse within seasonal and annual reports.
- Rainfall reset calendar object reuse.
- Timezone object reuse during rainfall calculations.
- Fast calendar processing for ordinary recording intervals.
- Annual report generation performance.
- Rainfall uncertainty and recording gap detection.
- Rainfall counter agreement validation.
- Handling of scheduled rainfall counter resets.
- Leap-year and daylight-saving calendar handling.

### Performance

- Approximately 50 percent reduction in annual report
  generation time on the development benchmark server.
- Tested with over 1.37 million synthetic database records.
- Approximately 192 MiB peak PHP memory during annual reporting.
- Identical complete annual report output before and after
  the final calendar optimisations.
- All 76 rainfall regression tests passed.
- All 641,232 calendar equivalence comparisons passed.

### Compatibility

- Existing historical weather observations are preserved.
- Adds a rainfall configuration history database table.
- Requires the standard Nextcloud application upgrade process.
- No additional external services required.
- Developed and tested using the Ecowitt GW1100 gateway.
- Non-default gateway reset mappings require further
  hardware and firmware compatibility verification.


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
