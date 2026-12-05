<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Controller;

use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\IUserSession;
use OCP\IGroupManager;
use OCP\IRequest;
use OCP\IConfig;
use OCA\WeatherStation\Service\EcowittService;

class ConfigurationController extends Controller {

    private const APP = 'weatherstation';

    private const UNITS = [
        'temperature' => ['C', 'F'],
        'wind' => ['mph', 'km/h', 'm/s', 'kn'],
        'rain' => ['mm', 'in'],
        'pressure' => ['hPa', 'inHg', 'kPa'],
        'distance' => ['mi', 'km'],
    ];

    public function __construct(
        IRequest $request,
        private IConfig $config,
        private EcowittService $ecowitt,
        private IUserSession $userSession,
        private IGroupManager $groupManager
    ) {
        parent::__construct(self::APP, $request);
    }

    #[NoAdminRequired]
    public function index(): DataResponse {
        $user = $this->userSession->getUser();
        $isAdmin = $user !== null
            && $this->groupManager->isAdmin($user->getUID());

        $units = [];

        foreach (self::UNITS as $key => $allowed) {
            $value = $this->config->getAppValue(
                self::APP,
                'unit_' . $key,
                $allowed[0]
            );

            $units[$key] = in_array($value, $allowed, true)
                ? $value
                : $allowed[0];
        }

        $names = json_decode(
            $this->config->getAppValue(
                self::APP,
                'sensor_names',
                '{}'
            ),
            true
        );

        return new DataResponse([
            'success' => true,
            'data' => [
                'gateway_ip' => $isAdmin ? $this->config->getAppValue(
                    self::APP,
                    'gateway_ip',
                    ''
                ) : '',
                'station_timezone' => $this->config->getAppValue(
                    self::APP,
                    'station_timezone',
                    'UTC'
                ),
                'station_hemisphere' => $this->config->getAppValue(
                    self::APP,
                    'station_hemisphere',
                    'north'
                ),
                'units' => $units,
                'sensor_names' => (object) (
                    is_array($names) ? $names : []
                ),
            ],
        ]);
    }

    public function save(
        string $gateway_ip,
        array $units,
        array $sensor_names,
        ?string $station_timezone = null,
        ?string $station_hemisphere = null
    ): DataResponse {

        $gateway_ip = trim($gateway_ip);

        if (!$this->validGateway($gateway_ip)) {
            return new DataResponse([
                'success' => false,
                'error' => 'Enter a valid private LAN IPv4 address.',
            ], 400);
        }

        foreach (self::UNITS as $key => $allowed) {
            if (!in_array($units[$key] ?? null, $allowed, true)) {
                return new DataResponse([
                    'success' => false,
                    'error' => 'Invalid measurement unit: ' . $key,
                ], 400);
            }
        }

        if ($station_timezone !== null &&
            !in_array(
                $station_timezone,
                \DateTimeZone::listIdentifiers(),
                true
            )
        ) {
            return new DataResponse([
                'success' => false,
                'error' => 'Invalid station timezone.',
            ], 400);
        }

        if (
            $station_hemisphere !== null &&
            !in_array(
                $station_hemisphere,
                ['north', 'south'],
                true
            )
        ) {
            return new DataResponse([
                'success' => false,
                'error' => 'Invalid station hemisphere.',
            ], 400);
        }

        $cleanNames = [];

        foreach ($sensor_names as $id => $name) {
            $id = strtoupper((string) $id);

            if (!preg_match('/^[A-F0-9]{1,16}$/', $id)) {
                continue;
            }

            if (!is_string($name)) {
                continue;
            }

            $name = trim($name);

            if ($name !== '') {
                $cleanNames[$id] = mb_substr($name, 0, 80);
            }
        }

        $this->config->setAppValue(
            self::APP,
            'gateway_ip',
            $gateway_ip
        );

        foreach (self::UNITS as $key => $allowed) {
            $this->config->setAppValue(
                self::APP,
                'unit_' . $key,
                $units[$key]
            );
        }

        $this->config->setAppValue(
            self::APP,
            'sensor_names',
            json_encode(
                (object) $cleanNames,
                JSON_THROW_ON_ERROR
            )
        );

        if ($station_timezone !== null) {
            $this->config->setAppValue(
                self::APP,
                'station_timezone',
                $station_timezone
            );
        }

        if ($station_hemisphere !== null) {
            $this->config->setAppValue(
                self::APP,
                'station_hemisphere',
                $station_hemisphere
            );
        }

        return $this->index();
    }

    public function test(string $gateway_ip): DataResponse {

        $gateway_ip = trim($gateway_ip);

        if (!$this->validGateway($gateway_ip)) {
            return new DataResponse([
                'success' => false,
                'error' => 'Invalid private LAN IPv4 address.',
            ], 400);
        }

        try {
            $version = $this->ecowitt->getVersion($gateway_ip);

            if (
                empty($version['version']) ||
                !preg_match('/^(?:Version:\s*)?GW[0-9]/i', trim((string) $version['version']))
            ) {
                throw new \RuntimeException(
                    'Unrecognised gateway response.'
                );
            }

            return new DataResponse([
                'success' => true,
                'data' => $version,
            ]);

        } catch (\RuntimeException $e) {
            return new DataResponse([
                'success' => false,
                'error' => $e->getMessage(),
            ], 503);
        }
    }

    private function validGateway(string $ip): bool {

        if (!filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_IPV4
        )) {
            return false;
        }

        $parts = array_map('intval', explode('.', $ip));

        return $parts[0] === 10 ||
            (
                $parts[0] === 172 &&
                $parts[1] >= 16 &&
                $parts[1] <= 31
            ) ||
            (
                $parts[0] === 192 &&
                $parts[1] === 168
            );
    }
}
