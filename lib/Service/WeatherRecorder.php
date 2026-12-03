<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Service;

use OCP\IDBConnection;
use OCP\DB\Exception;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Throwable;

class WeatherRecorder {

    public function __construct(
        private IDBConnection $db,
        private EcowittService $ecowitt,
        private WeatherNormalizer $normalizer,
        private LoggerInterface $logger
    ) {
    }

    private function insert(
        string $table,
        array $values
    ): void {

        $qb = $this->db->getQueryBuilder();

        $qb->insert($table);

        foreach ($values as $column => $value) {
            $qb->setValue(
                $column,
                $qb->createNamedParameter($value)
            );
        }

        $qb->executeStatement();
    }

    private function sampleExists(int $slot): bool {

        $qb = $this->db->getQueryBuilder();

        $qb->select('id')
            ->from('weatherstation_obs')
            ->where(
                $qb->expr()->eq(
                    'sample_slot',
                    $qb->createNamedParameter($slot)
                )
            )
            ->setMaxResults(1);

        $result = $qb->executeQuery();

        try {
            return $result->fetchOne() !== false;
        } finally {
            $result->closeCursor();
        }
    }

    public function record(): array {

        $recordedAt = time();
        $slot = intdiv($recordedAt, 300) * 300;

        if ($this->sampleExists($slot)) {
            return [
                'status' => 'skipped',
                'reason' => 'Sample already recorded',
                'sample_slot' => $slot,
            ];
        }

        $data = $this->ecowitt->getLiveData();

        $observations =
            $this->normalizer->observations($data);

        $valid = array_filter(
            $observations,
            static fn ($value) => $value !== null
        );

        if (empty($valid)) {
            throw new RuntimeException(
                'Gateway returned no usable weather observations.'
            );
        }

        try {
            $registered = $this->ecowitt->getSensors();
        } catch (RuntimeException $e) {

            $registered = [];

            $this->logger->warning(
                'WeatherStation: Sensor registry unavailable.',
                [
                    'app' => 'weatherstation',
                    'exception' => $e,
                ]
            );
        }

        $rain = $this->normalizer->rainfall($data);

        $sensors = $this->normalizer->sensors(
            $data,
            $registered
        );

        $this->db->beginTransaction();

        try {

            $this->insert(
                'weatherstation_obs',
                array_merge(
                    [
                        'recorded_at' => $recordedAt,
                        'sample_slot' => $slot,
                    ],
                    $observations
                )
            );

            $observationId = (int) $this->db->lastInsertId(
                'weatherstation_obs'
            );

            foreach ($rain as $row) {

                $this->insert(
                    'weatherstation_rain',
                    array_merge(
                        ['observation_id' => $observationId],
                        $row
                    )
                );
            }

            foreach ($sensors as $row) {

                $this->insert(
                    'weatherstation_sensors',
                    array_merge(
                        ['observation_id' => $observationId],
                        $row
                    )
                );
            }

            $this->db->commit();

        } catch (Throwable $e) {

            $this->db->rollBack();

            if (
                $e instanceof Exception &&
                $e->getReason() ===
                    Exception::REASON_UNIQUE_CONSTRAINT_VIOLATION &&
                $this->sampleExists($slot)
            ) {
                return [
                    'status' => 'skipped',
                    'reason' => 'Sample already recorded',
                    'sample_slot' => $slot,
                ];
            }

            throw $e;
        }

        return [
            'status' => 'recorded',
            'observation_id' => $observationId,
            'recorded_at' => $recordedAt,
            'sample_slot' => $slot,
            'rain_records' => count($rain),
            'sensor_records' => count($sensors),
        ];
    }
}
