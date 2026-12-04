<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Service;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

class SeasonCalendarService {

    private const SEASONS = [
        'north' => [
            'spring' => 3,
            'summer' => 6,
            'autumn' => 9,
            'winter' => 12,
        ],
        'south' => [
            'spring' => 9,
            'summer' => 12,
            'autumn' => 3,
            'winter' => 6,
        ],
    ];

    public function getSeason(
        int $year,
        string $season,
        string $hemisphere = 'north',
        string $timezone = 'UTC'
    ): array {

        if (
            $year < 1970
            || $year > 9998
            || !isset(self::SEASONS[$hemisphere][$season])
        ) {
            throw new InvalidArgumentException(
                'Invalid season, year or hemisphere.'
            );
        }

        $zone = new DateTimeZone($timezone);

        $month = self::SEASONS[$hemisphere][$season];

        $start = new DateTimeImmutable(
            sprintf('%04d-%02d-01', $year, $month),
            $zone
        );

        $end = $start->modify('+3 months');

        $months = [];

        for ($i = 0; $i < 3; $i++) {
            $months[] = $start
                ->modify('+' . $i . ' months')
                ->format('Y-m');
        }

        return [
            'season' => $season,
            'year' => $year,
            'hemisphere' => $hemisphere,
            'timezone' => $timezone,
            'start_date' => $start->format('Y-m-d'),
            'end_date_exclusive' => $end->format('Y-m-d'),
            'months' => $months,
            'label' => ucfirst($season) . ' ' .
                $year .
                (
                    $start->format('Y') !==
                    $end->modify('-1 day')->format('Y')
                        ? '/' . $end->format('Y')
                        : ''
                ),
        ];
    }

    public function getCurrentSeason(
        string $hemisphere = 'north',
        string $timezone = 'UTC'
    ): array {

        if (!isset(self::SEASONS[$hemisphere])) {
            throw new InvalidArgumentException(
                'Invalid hemisphere.'
            );
        }

        $now = new DateTimeImmutable(
            'now',
            new DateTimeZone($timezone)
        );

        $month = (int) $now->format('n');
        $year = (int) $now->format('Y');

        $startMonth = match (true) {
            $month <= 2 => 12,
            $month <= 5 => 3,
            $month <= 8 => 6,
            $month <= 11 => 9,
            default => 12,
        };

        if ($month <= 2) {
            $year--;
        }

        $season = array_search(
            $startMonth,
            self::SEASONS[$hemisphere],
            true
        );

        return $this->getSeason(
            $year,
            $season,
            $hemisphere,
            $timezone
        );
    }
}
