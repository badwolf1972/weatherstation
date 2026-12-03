<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Service;

class WeatherNormalizer {

    public function number(mixed $value): ?float {
        if (!is_scalar($value)) {
            return null;
        }

        if (!preg_match(
            '/^\s*([+-]?(?:\d+(?:\.\d*)?|\.\d+))/',
            (string) $value,
            $matches
        )) {
            return null;
        }

        $number = (float) $matches[1];

        return is_finite($number) ? $number : null;
    }

    public function convert(
        mixed $value,
        string $kind,
        string $unit = ''
    ): ?float {

        $number = $this->number($value);

        if ($number === null) {
            return null;
        }

        $source = strtolower(
            trim((string) $value . ' ' . $unit)
        );

        $source = preg_replace(
            '/^[+-]?(?:\d+(?:\.\d*)?|\.\d+)\s*/',
            '',
            $source
        );

        $source = str_replace(
            [' ', '°'],
            '',
            $source
        );

        $result = match ($kind) {

            'temperature' => match ($source) {
                'f' => ($number - 32) * 5 / 9,
                'c' => $number,
                default => null,
            },

            'wind' => match ($source) {
                'mph' => $number * 0.44704,
                'km/h', 'kmh', 'kph' => $number / 3.6,
                'kn', 'knot', 'knots', 'kt' =>
                    $number * 0.514444,
                'm/s', 'mps' => $number,
                default => null,
            },

            'rain' => match ($source) {
                'mm', 'mm/hr', 'mm/h' => $number,
                'in', 'inch', 'in/hr', 'in/h' =>
                    $number * 25.4,
                default => null,
            },

            'pressure' => match ($source) {
                'hpa', 'mbar', 'mb' => $number,
                'inhg' => $number * 33.8638866667,
                'kpa' => $number * 10,
                'mmhg' => $number * 1.333223874,
                default => null,
            },

            'distance' => match ($source) {
                'mi', 'mile', 'miles' =>
                    $number * 1.609344,
                'km' => $number,
                default => null,
            },

            'solar' => match ($source) {
                'w/m2', 'w/m²' => $number,
                default => null,
            },

            'vpd' => match ($source) {
                'kpa' => $number,
                'hpa' => $number / 10,
                default => null,
            },

            default => $number,
        };

        return $result === null
            ? null
            : round($result, 6);
    }

    private function reading(
        array $items,
        string $id,
        string $kind = 'number'
    ): ?float {

        foreach ($items as $item) {
            if (
                strcasecmp(
                    (string) ($item['id'] ?? ''),
                    $id
                ) === 0
            ) {
                return $this->convert(
                    $item['val'] ?? null,
                    $kind,
                    (string) ($item['unit'] ?? '')
                );
            }
        }

        return null;
    }

    public function observations(array $data): array {

        $common = $data['common_list'] ?? [];
        $indoor = $data['wh25'][0] ?? [];
        $lightning = $data['lightning'][0] ?? [];

        $lightningCount = $this->number(
            $lightning['count'] ?? null
        );

        return [
            'outdoor_temp' =>
                $this->reading($common, '0x02', 'temperature'),

            'outdoor_humidity' =>
                $this->reading($common, '0x07'),

            'feels_like' =>
                $this->reading($common, '3', 'temperature'),

            'dew_point' =>
                $this->reading($common, '0x03', 'temperature'),

            'indoor_temp' => $this->convert(
                $indoor['intemp'] ?? null,
                'temperature',
                $indoor['unit'] ?? ''
            ),

            'indoor_humidity' =>
                $this->number($indoor['inhumi'] ?? null),

            'pressure_relative' => $this->convert(
                $indoor['rel'] ?? null,
                'pressure'
            ),

            'pressure_absolute' => $this->convert(
                $indoor['abs'] ?? null,
                'pressure'
            ),

            'wind_speed' =>
                $this->reading($common, '0x0B', 'wind'),

            'wind_gust' =>
                $this->reading($common, '0x0C', 'wind'),

            'wind_direction' =>
                $this->reading($common, '0x0A'),

            'wind_daily_max' =>
                $this->reading($common, '0x19', 'wind'),

            'solar_radiation' =>
                $this->reading($common, '0x15', 'solar'),

            'uv_index' =>
                $this->reading($common, '0x17'),

            'vpd' =>
                $this->reading($common, '5', 'vpd'),

            'lightning_distance' => $this->convert(
                $lightning['distance'] ?? null,
                'distance'
            ),

            'lightning_count' =>
                $lightningCount === null
                    ? null
                    : (int) $lightningCount,

            'lightning_time' => null,
        ];
    }

    public function rainfall(array $data): array {

        $rows = [];

        foreach ([
            'rain' => 'traditional',
            'piezoRain' => 'piezo',
        ] as $key => $type) {

            if (empty($data[$key])) {
                continue;
            }

            $items = $data[$key];

            $rows[] = [
                'rain_type' => $type,

                'rain_rate' =>
                    $this->reading($items, '0x0E', 'rain'),

                'rain_daily' =>
                    $this->reading($items, '0x10', 'rain'),

                'rain_weekly' =>
                    $this->reading($items, '0x11', 'rain'),

                'rain_monthly' =>
                    $this->reading($items, '0x12', 'rain'),

                'rain_yearly' =>
                    $this->reading($items, '0x13', 'rain'),
            ];
        }

        return $rows;
    }

    public function sensors(
        array $data,
        array $registered
    ): array {

        $rows = [];
        $registry = [];

        foreach ($registered as $sensor) {

            $model = strtolower(
                (string) ($sensor['img'] ?? '')
            );

            $name = (string) ($sensor['name'] ?? '');

            if (!preg_match('/CH\s*(\d+)/i', $name, $match)) {
                continue;
            }

            $channel = (int) $match[1];

            $registry[$model . ':' . $channel] = $sensor;
        }

        $groups = [
            'ch_aisle' => 'wh31',
            'ch_temp'  => 'wh34',
            'ch_soil'  => 'wh51',
            'ch_pm25'  => 'wh41',
        ];

        foreach ($groups as $group => $model) {

            foreach ($data[$group] ?? [] as $item) {

                $channel = (int) ($item['channel'] ?? 0);

                if ($channel < 1) {
                    continue;
                }

                $key = $model . ':' . $channel;
                $sensor = $registry[$key] ?? [];

                $battery = $this->number(
                    $item['battery'] ?? $sensor['batt'] ?? null
                );

                $rssi = $this->number(
                    $sensor['rssi'] ?? null
                );

                $rows[$key] = [
                    'sensor_id' => isset($sensor['id'])
                        ? strtoupper((string) $sensor['id'])
                        : null,

                    'sensor_model' => $model,
                    'channel' => $channel,

                    'temperature' => $this->convert(
                        $item['temp'] ?? null,
                        'temperature',
                        $item['unit'] ?? ''
                    ),

                    'humidity' => $model !== 'wh51'
                        ? $this->number($item['humidity'] ?? null)
                        : null,

                    'soil_moisture' => $model === 'wh51'
                        ? $this->number($item['humidity'] ?? null)
                        : null,

                    'pm25' => $this->number(
                        $item['PM25'] ?? null
                    ),

                    'pm25_average' => $this->number(
                        $item['PM25_24H'] ?? null
                    ),

                    'aqi' => $this->number(
                        $item['PM25_RealAQI'] ?? null
                    ),

                    'battery_code' => $battery === null
                        ? null
                        : (int) $battery,

                    'rssi' => $rssi === null
                        ? null
                        : (int) $rssi,
                ];
            }
        }

        // Retain health information for registered sensors
        // even when no live environmental reading exists.
        foreach ($registered as $sensor) {

            $model = strtolower(
                (string) ($sensor['img'] ?? '')
            );

            $id = strtoupper(
                (string) ($sensor['id'] ?? '')
            );

            if ($model === '' || $id === '' || $id === 'FFFFFFFF') {
                continue;
            }

            $channel = 0;

            if (preg_match(
                '/CH\s*(\d+)/i',
                (string) ($sensor['name'] ?? ''),
                $match
            )) {
                $channel = (int) $match[1];
            }

            $key = $model . ':' . $channel;

            if (isset($rows[$key])) {
                continue;
            }

            $battery = $this->number(
                $sensor['batt'] ?? null
            );

            $rssi = $this->number(
                $sensor['rssi'] ?? null
            );

            $rows[$key] = [
                'sensor_id' => $id,
                'sensor_model' => $model,
                'channel' => $channel,
                'temperature' => null,
                'humidity' => null,
                'soil_moisture' => null,
                'pm25' => null,
                'pm25_average' => null,
                'aqi' => null,
                'battery_code' => $battery === null
                    ? null
                    : (int) $battery,
                'rssi' => $rssi === null
                    ? null
                    : (int) $rssi,
            ];
        }

        return array_values($rows);
    }
}
