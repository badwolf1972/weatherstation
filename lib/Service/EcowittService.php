<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Service;

use OCP\IConfig;
use RuntimeException;

class EcowittService {

    public function __construct(
        private IConfig $config
    ) {
    }

    private function request(string $endpoint, ?string $overrideIp = null): array {
        $ip = $overrideIp ?? $this->config->getAppValue(
            'weatherstation',
            'gateway_ip',
            ''
        );

        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            throw new RuntimeException(
                'A valid gateway IPv4 address is required.'
            );
        }

        $url = 'http://' . $ip . '/' . $endpoint;

        $curl = curl_init($url);

        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP,
            CURLOPT_PROXY => '',
        ]);

        $response = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $error = curl_error($curl);

        curl_close($curl);

        if ($response === false || $status !== 200) {
            throw new RuntimeException(
                'Unable to communicate with Ecowitt gateway.'
            );
        }

        $data = json_decode($response, true);

        if (!is_array($data)) {
            throw new RuntimeException(
                'Invalid response from Ecowitt gateway.'
            );
        }

        return $data;
    }

    public function getVersion(?string $ip = null): array {
        return $this->request('get_version', $ip);
    }

    public function getLiveData(): array {
        return $this->request('get_livedata_info');
    }

    public function getUnits(): array {
        return $this->request('get_units_info');
    }

    public function getRainfallSettings(): array {
        return $this->request('get_rain_totals');
    }

    public function getDeviceInfo(): array {
        return $this->request('get_device_info');
    }

    public function discoverRainfallConfiguration(): array {

        $rain = $this->getRainfallSettings();
        $device = $this->getDeviceInfo();

        $hour = filter_var(
            $rain['rstRainDay'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => [
                'min_range' => 0,
                'max_range' => 23,
            ]]
        );

        $weekday = filter_var(
            $rain['rstRainWeek'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => [
                'min_range' => 0,
                'max_range' => 6,
            ]]
        );

        $month = filter_var(
            $rain['rstRainYear'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => [
                'min_range' => 0,
                'max_range' => 11,
            ]]
        );

        $timezone = $device['tz_name'] ?? null;

        if (
            $hour === false
            || $weekday === false
            || $month === false
            || !is_string($timezone)
            || !in_array(
                $timezone,
                \DateTimeZone::listIdentifiers(
                    \DateTimeZone::ALL_WITH_BC
                ),
                true
            )
        ) {
            throw new RuntimeException(
                'Unable to discover a valid rainfall reset configuration.'
            );
        }

        return [
            'timezone' => $timezone,
            'daily_reset_hour' => $hour,
            'weekly_reset_day' => $weekday,
            'annual_reset_month' => $month + 1,
            'discovered_at' => time(),
            'source' => 'gateway',
        ];
    }

    public function getSensors(): array {
        $version = $this->getVersion();

        $pages = max(
            1,
            min(20, (int) ($version['sensorid_page'] ?? 1))
        );

        $sensors = [];

        for ($page = 1; $page <= $pages; $page++) {
            $data = $this->request(
                'get_sensors_info?page=' . $page
            );

            foreach ($data as $sensor) {
                if (
                    !empty($sensor['id']) &&
                    strtoupper($sensor['id']) !== 'FFFFFFFF'
                ) {
                    $sensors[] = $sensor;
                }
            }
        }

        return $sensors;
    }
}
