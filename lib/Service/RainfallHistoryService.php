<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Service;

use OCP\IDBConnection;
use OCP\DB\QueryBuilder\IQueryBuilder;
use InvalidArgumentException;

class RainfallHistoryService {

    private const TYPES = [
        'traditional',
        'piezo',
    ];

    public function __construct(
        private IDBConnection $db,
        private RainfallConfigurationService $configurationService
    ) {
    }

    private function validateRange(int $from, int $to): void {

        if ($from < 0 || $to <= $from) {
            throw new InvalidArgumentException(
                'Invalid rainfall date range.'
            );
        }

        if (($to - $from) > 367 * 86400) {
            throw new InvalidArgumentException(
                'Maximum internal historical range is 367 elapsed days.'
            );
        }
    }

    private function rainfallQuery(): IQueryBuilder {

        $qb = $this->db->getQueryBuilder();

        $qb->select(
            'o.sample_slot',
            'o.recorded_at',
            'r.rain_type',
            'r.rain_rate',
            'r.rain_daily',
            'r.rain_weekly',
            'r.rain_monthly',
            'r.rain_yearly'
        )
        ->from('weatherstation_rain', 'r')
        ->innerJoin(
            'r',
            'weatherstation_obs',
            'o',
            $qb->expr()->eq(
                'o.id',
                'r.observation_id'
            )
        );

        return $qb;
    }

    public function getBaseline(
        string $type,
        int $from
    ): ?array {

        if (!in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException(
                'Unsupported rainfall sensor.'
            );
        }

        $qb = $this->rainfallQuery();

        $qb->where(
            $qb->expr()->eq(
                'r.rain_type',
                $qb->createNamedParameter($type)
            )
        )
        ->andWhere(
            $qb->expr()->lt(
                'o.sample_slot',
                $qb->createNamedParameter(
                    $from,
                    IQueryBuilder::PARAM_INT
                )
            )
        )
        ->orderBy('o.sample_slot', 'DESC')
        ->setMaxResults(1);

        $result = $qb->executeQuery();

        try {
            $row = $result->fetchAssociative();

            return $row === false ? null : $row;

        } finally {
            $result->closeCursor();
        }
    }

    public function getReadings(
        int $from,
        int $to
    ): array {

        $this->validateRange($from, $to);

        $qb = $this->rainfallQuery();

        $qb->where(
            $qb->expr()->gte(
                'o.sample_slot',
                $qb->createNamedParameter(
                    $from,
                    IQueryBuilder::PARAM_INT
                )
            )
        )
        ->andWhere(
            $qb->expr()->lte(
                'o.sample_slot',
                $qb->createNamedParameter(
                    $to,
                    IQueryBuilder::PARAM_INT
                )
            )
        )
        ->orderBy('o.sample_slot', 'ASC')
        ->addOrderBy('r.rain_type', 'ASC');

        $result = $qb->executeQuery();

        $readings = [
            'traditional' => [],
            'piezo' => [],
        ];

        try {

            while ($row = $result->fetchAssociative()) {

                $type = $row['rain_type'];

                if (isset($readings[$type])) {
                    $readings[$type][] = $row;
                }
            }

        } finally {
            $result->closeCursor();
        }

        $baseline = [
            'traditional' => $this->getBaseline(
                'traditional',
                $from
            ),
            'piezo' => $this->getBaseline(
                'piezo',
                $from
            ),
        ];

        $configurationFrom = $from;
        $configurationTo = $to;

        foreach (self::TYPES as $type) {

            if ($baseline[$type] !== null) {

                $configurationFrom = min(
                    $configurationFrom,
                    (int) $baseline[$type]['recorded_at']
                );
            }

            if ($readings[$type] !== []) {

                $first = $readings[$type][0];

                $last = $readings[$type][
                    count($readings[$type]) - 1
                ];

                $configurationFrom = min(
                    $configurationFrom,
                    (int) $first['recorded_at']
                );

                $configurationTo = max(
                    $configurationTo,
                    (int) $last['recorded_at']
                );
            }
        }

        $configurations = $this->configurationService
            ->getConfigurationHistory(
                $configurationFrom,
                $configurationTo
            );

        return [
            'from' => $from,
            'to' => $to,
            'baseline' => $baseline,
            'readings' => $readings,
            'configurations' => $configurations,
        ];
    }
}
