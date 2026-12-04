<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Service;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

class AnnualStatisticsService {

    public function __construct(
        private PeriodStatisticsService $periodStatistics
    ) {
    }

    public function getAnnualStatistics(
        int $year,
        string $timezone = 'UTC'
    ): array {

        if ($year < 1970 || $year > 9998) {
            throw new InvalidArgumentException(
                'Invalid reporting year.'
            );
        }

        $zone = new DateTimeZone($timezone);

        $now = new DateTimeImmutable('now', $zone);

        $currentYear = (int) $now->format('Y');

        if ($year > $currentYear) {
            throw new InvalidArgumentException(
                'Cannot generate a report for a future year.'
            );
        }

        $startDate = sprintf(
            '%04d-01-01',
            $year
        );

        $endDate = sprintf(
            '%04d-01-01',
            $year + 1
        );

        $this->periodStatistics->beginReportReuse();

        try {
            $report = $this->periodStatistics
                ->getPeriodStatistics(
                    $startDate,
                    $endDate,
                    $timezone
                );

            $monthlyBreakdown = [];

            $currentMonth = $now->format('Y-m');

            for ($number = 1; $number <= 12; $number++) {

                $month = sprintf(
                    '%04d-%02d',
                    $year,
                    $number
                );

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

            $report['year'] = $year;

            $report['monthly_breakdown'] =
                $monthlyBreakdown;

            return $report;

        } finally {
            $this->periodStatistics->endReportReuse();
        }
    }

    public function getCurrentAnnualStatistics(
        string $timezone = 'UTC'
    ): array {

        $now = new DateTimeImmutable(
            'now',
            new DateTimeZone($timezone)
        );

        return $this->getAnnualStatistics(
            (int) $now->format('Y'),
            $timezone
        );
    }
}
