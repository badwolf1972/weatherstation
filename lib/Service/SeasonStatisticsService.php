<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Service;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

class SeasonStatisticsService {

    public function __construct(
        private SeasonCalendarService $calendar,
        private PeriodStatisticsService $periodStatistics
    ) {
    }

    public function getSeasonStatistics(
        int $year,
        string $season,
        string $hemisphere = 'north',
        string $timezone = 'UTC'
    ): array {

        $calendar = $this->calendar->getSeason(
            $year,
            $season,
            $hemisphere,
            $timezone
        );

        $zone = new DateTimeZone($timezone);

        $now = new DateTimeImmutable('now', $zone);

        $start = new DateTimeImmutable(
            $calendar['start_date'],
            $zone
        );

        if ($start > $now) {
            throw new InvalidArgumentException(
                'Cannot generate a report for a future season.'
            );
        }

        $this->periodStatistics->beginReportReuse();

        try {
            $report = $this->periodStatistics
                ->getPeriodStatistics(
                    $calendar['start_date'],
                    $calendar['end_date_exclusive'],
                    $timezone
                );

            $monthlyBreakdown = [];

            $currentMonth = $now->format('Y-m');

            foreach ($calendar['months'] as $month) {

                if ($month > $currentMonth) {

                    $monthlyBreakdown[] = [
                        'month' => $month,
                        'future' => true,
                        'period_finished' => false,
                        'coverage' => null,
                        'measurements' => null,
                        'rainfall' => null,
                        'wind_direction' => null,
                        'solar_irradiation' => null,
                        'frost' => null,
                    ];

                    continue;
                }

                $monthly = $this->periodStatistics
                    ->getMonthlyStatistics(
                        $month,
                        $timezone
                    );

                $rainfall = $monthly['rainfall'];

                foreach ($rainfall as &$sensor) {
                    unset($sensor['daily_breakdown']);
                }

                unset($sensor);

                $monthlyBreakdown[] = [
                    'month' => $month,
                    'future' => false,
                    'period_finished' =>
                        $monthly['period_finished'],
                    'coverage' =>
                        $monthly['coverage'],
                    'measurements' =>
                        $monthly['measurements'],
                    'rainfall' =>
                        $rainfall,
                    'wind_direction' =>
                        $monthly['wind_direction'],
                    'solar_irradiation' =>
                        $monthly['solar_irradiation'],
                    'frost' =>
                        $monthly['frost'],
                ];
            }

            $report['season'] = $calendar;

            $report['monthly_breakdown'] =
                $monthlyBreakdown;

            return $report;

        } finally {
            $this->periodStatistics->endReportReuse();
        }
    }

    public function getCurrentSeasonStatistics(
        string $hemisphere = 'north',
        string $timezone = 'UTC'
    ): array {

        $calendar = $this->calendar
            ->getCurrentSeason(
                $hemisphere,
                $timezone
            );

        return $this->getSeasonStatistics(
            $calendar['year'],
            $calendar['season'],
            $hemisphere,
            $timezone
        );
    }
}
