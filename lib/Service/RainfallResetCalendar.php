<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Service;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

class RainfallResetCalendar {

    private array $timezoneCache = [];

    private function localTime(
        int $timestamp,
        DateTimeZone $timezone
    ): DateTimeImmutable {

        return (new DateTimeImmutable(
            '@' . $timestamp
        ))->setTimezone($timezone);
    }

    public function crossedResets(
        int $from,
        int $to,
        array $configuration
    ): array {

        if ($to <= $from) {
            throw new InvalidArgumentException(
                'Invalid rainfall reset interval.'
            );
        }

        $timezoneName = $configuration['timezone'];

        $timezone = $this->timezoneCache[$timezoneName]
            ??= new DateTimeZone($timezoneName);

        $hour = (int) $configuration['daily_reset_hour'];
        $weekday = (int) $configuration['weekly_reset_day'];
        $month = (int) $configuration['annual_reset_month'];

        if (
            $hour < 0 || $hour > 23
            || $weekday < 0 || $weekday > 6
            || $month < 1 || $month > 12
        ) {
            throw new InvalidArgumentException(
                'Invalid rainfall reset configuration.'
            );
        }

        // Ordinary UTC intervals within the same day
        // cannot cross a midnight reset boundary.
        if (
            $configuration['timezone'] === 'UTC'
            && $hour === 0
            && $from >= 0
            && intdiv($from, 86400) === intdiv($to, 86400)
        ) {
            return [];
        }

        $start = $this->localTime($from, $timezone);
        $end = $this->localTime($to, $timezone);

        $resets = [
            'rain_yearly' => false,
            'rain_monthly' => false,
            'rain_weekly' => false,
            'rain_daily' => false,
        ];

        $day = $start->setTime(0, 0);
        $lastDay = $end->setTime(0, 0);

        while ($day <= $lastDay) {

            $dailyBoundary = $day->setTime($hour, 0);
            $midnight = $day->getTimestamp();

            $dailyTimestamp =
                $dailyBoundary->getTimestamp();

            if (
                $dailyTimestamp > $from
                && $dailyTimestamp <= $to
            ) {
                $resets['rain_daily'] = true;
            }

            if (
                $midnight > $from
                && $midnight <= $to
            ) {

                if ((int) $day->format('w') === $weekday) {
                    $resets['rain_weekly'] = true;
                }

                if ((int) $day->format('j') === 1) {

                    $resets['rain_monthly'] = true;

                    if ((int) $day->format('n') === $month) {
                        $resets['rain_yearly'] = true;
                    }
                }
            }

            $day = $day->modify('+1 day')->setTime(0, 0);
        }

        // A clock transition can skip or repeat
        // a configured local reset hour.
        $transitions = $timezone->getTransitions(
            $from,
            $to
        );

        if (is_array($transitions)) {

            foreach ($transitions as $transition) {

                if (
                    $transition['ts'] > $from
                    && $transition['ts'] <= $to
                ) {
                    $resets['rain_daily'] = true;
                }
            }
        }

        return array_keys(
            array_filter($resets)
        );
    }
}
