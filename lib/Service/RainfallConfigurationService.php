<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Service;

use OCP\IDBConnection;
use OCP\IConfig;
use RuntimeException;
use InvalidArgumentException;
use Throwable;
use OCP\Lock\ILockingProvider;
use OCP\Lock\LockedException;

class RainfallConfigurationService {

    private const REFRESH_INTERVAL = 3600;
    private const RETRY_INTERVAL = 900;
    private const LOCK_PATH = 'weatherstation/rainfall-configuration';

    private const FIELDS = [
        'timezone',
        'daily_reset_hour',
        'weekly_reset_day',
        'annual_reset_month',
    ];

    public function __construct(
        private IDBConnection $db,
        private IConfig $config,
        private EcowittService $ecowitt,
        private ILockingProvider $locking
    ) {
    }

    public function getLatestConfiguration(): ?array {

        $qb = $this->db->getQueryBuilder();

        $qb->select('*')
            ->from('weatherstation_rain_config')
            ->orderBy('first_observed', 'DESC')
            ->addOrderBy('id', 'DESC')
            ->setMaxResults(1);

        $result = $qb->executeQuery();

        try {

            $row = $result->fetchAssociative();

            return $row === false ? null : $row;

        } finally {

            $result->closeCursor();
        }
    }

    public function getConfigurationHistory(
        int $from,
        int $to
    ): array {

        if ($from < 0 || $to <= $from) {
            throw new InvalidArgumentException(
                'Invalid configuration history range.'
            );
        }

        $configurations = [];

        foreach (['overlapping', 'before', 'after'] as $scope) {

            $qb = $this->db->getQueryBuilder();

            $qb->select('*')
                ->from('weatherstation_rain_config');

            if ($scope === 'overlapping') {

                $qb->where(
                    $qb->expr()->lte(
                        'first_observed',
                        $qb->createNamedParameter($to)
                    )
                )
                ->andWhere(
                    $qb->expr()->gte(
                        'last_confirmed',
                        $qb->createNamedParameter($from)
                    )
                );

            } elseif ($scope === 'before') {

                $qb->where(
                    $qb->expr()->lt(
                        'last_confirmed',
                        $qb->createNamedParameter($from)
                    )
                )
                ->orderBy('last_confirmed', 'DESC')
                ->addOrderBy('id', 'DESC')
                ->setMaxResults(1);

            } else {

                $qb->where(
                    $qb->expr()->gt(
                        'first_observed',
                        $qb->createNamedParameter($to)
                    )
                )
                ->orderBy('first_observed', 'ASC')
                ->addOrderBy('id', 'ASC')
                ->setMaxResults(1);
            }

            $result = $qb->executeQuery();

            try {

                while ($row = $result->fetchAssociative()) {

                    $configurations[(int) $row['id']] = $row;
                }

            } finally {

                $result->closeCursor();
            }
        }

        $configurations = array_values($configurations);

        usort(
            $configurations,
            static function (array $a, array $b): int {

                return (
                    (int) $a['first_observed']
                    <=> (int) $b['first_observed']
                ) ?: (
                    (int) $a['id']
                    <=> (int) $b['id']
                );
            }
        );

        return $configurations;
    }

    public function refresh(bool $force = false): array {

        try {

            $this->locking->acquireLock(
                self::LOCK_PATH,
                ILockingProvider::LOCK_EXCLUSIVE
            );

        } catch (LockedException $e) {

            return [
                'status' => 'skipped',
                'reason' => 'Configuration refresh already running',
            ];
        }

        try {

            $ip = $this->config->getAppValue(
                'weatherstation',
                'gateway_ip',
                ''
            );

            $lastFailure = (int) $this->config->getAppValue(
                'weatherstation',
                'rain_config_last_failure',
                '0'
            );

            $failedIp = $this->config->getAppValue(
                'weatherstation',
                'rain_config_failed_ip',
                ''
            );

            if (
                !$force
                && $failedIp === $ip
                && $lastFailure > 0
                && time() - $lastFailure < self::RETRY_INTERVAL
            ) {

                return [
                    'status' => 'skipped',
                    'reason' => 'Waiting before retrying discovery',
                ];
            }

            try {

                $result = $this->refreshUnlocked($force);

                if ($result['status'] !== 'skipped') {

                    $this->config->deleteAppValue(
                        'weatherstation',
                        'rain_config_last_failure'
                    );

                    $this->config->deleteAppValue(
                        'weatherstation',
                        'rain_config_failed_ip'
                    );
                }

                return $result;

            } catch (Throwable $e) {

                $this->config->setAppValue(
                    'weatherstation',
                    'rain_config_last_failure',
                    (string) time()
                );

                $this->config->setAppValue(
                    'weatherstation',
                    'rain_config_failed_ip',
                    $ip
                );

                throw $e;
            }

        } finally {

            $this->locking->releaseLock(
                self::LOCK_PATH,
                ILockingProvider::LOCK_EXCLUSIVE
            );
        }
    }

    private function refreshUnlocked(bool $force = false): array {

        $ip = $this->config->getAppValue(
            'weatherstation',
            'gateway_ip',
            ''
        );

        if (!filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_IPV4
        )) {
            throw new RuntimeException(
                'No valid weather gateway configured.'
            );
        }

        $latest = $this->getLatestConfiguration();

        $now = time();

        if (
            !$force
            && $latest !== null
            && $latest['gateway_ip'] === $ip
            && $now - (int) $latest['last_confirmed']
                < self::REFRESH_INTERVAL
        ) {
            return [
                'status' => 'skipped',
                'reason' => 'Configuration recently confirmed',
                'configuration' => $latest,
            ];
        }

        $discovered =
            $this->ecowitt
                ->discoverRainfallConfiguration();

        $now = (int) $discovered['discovered_at'];

        $unchanged =
            $latest !== null
            && $latest['gateway_ip'] === $ip;

        if ($unchanged) {

            foreach (self::FIELDS as $field) {

                if (
                    (string) $latest[$field] !==
                    (string) $discovered[$field]
                ) {
                    $unchanged = false;
                    break;
                }
            }
        }

        $qb = $this->db->getQueryBuilder();

        if ($unchanged) {

            $qb->update('weatherstation_rain_config')
                ->set(
                    'last_confirmed',
                    $qb->createNamedParameter($now)
                )
                ->where(
                    $qb->expr()->eq(
                        'id',
                        $qb->createNamedParameter(
                            $latest['id']
                        )
                    )
                );

            $qb->executeStatement();

            $latest['last_confirmed'] = $now;

            return [
                'status' => 'confirmed',
                'configuration' => $latest,
            ];
        }

        $values = [
            'gateway_ip' => $ip,
            'first_observed' => $now,
            'last_confirmed' => $now,
        ];

        foreach (self::FIELDS as $field) {

            $values[$field] = $discovered[$field];
        }

        $qb->insert('weatherstation_rain_config');

        foreach ($values as $column => $value) {

            $qb->setValue(
                $column,
                $qb->createNamedParameter($value)
            );
        }

        $qb->executeStatement();

        $values['id'] = (int) $this->db->lastInsertId(
            'weatherstation_rain_config'
        );

        return [
            'status' => 'recorded',
            'configuration' => $values,
        ];
    }
}
