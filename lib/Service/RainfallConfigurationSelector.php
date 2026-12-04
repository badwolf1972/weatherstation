<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Service;

class RainfallConfigurationSelector {

    public function classify(
        int $from,
        int $to,
        array $configurations
    ): array {

        if ($to <= $from) {
            return [
                'status' => 'invalid_interval',
                'configuration' => null,
            ];
        }

        $overlapping = [];

        foreach ($configurations as $configuration) {

            $first = (int) $configuration['first_observed'];
            $last = (int) $configuration['last_confirmed'];

            if ($first <= $to && $last >= $from) {
                $overlapping[] = $configuration;
            }
        }

        if (count($overlapping) > 1) {

            $gateways = array_unique(
                array_column($overlapping, 'gateway_ip')
            );

            return [
                'status' => count($gateways) > 1
                    ? 'gateway_changed'
                    : 'configuration_changed',
                'configuration' => null,
            ];
        }

        // Detect intervals inside or crossing the
        // uncertain gap between consecutive configurations.
        $ordered = array_values($configurations);

        usort(
            $ordered,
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

        $changeStatus = null;

        for ($i = 1; $i < count($ordered); $i++) {

            $before = $ordered[$i - 1];
            $after = $ordered[$i];

            $gapStart = (int) $before['last_confirmed'];
            $gapEnd = (int) $after['first_observed'];

            if (
                $gapEnd > $gapStart
                && $from < $gapEnd
                && $to > $gapStart
            ) {

                if (
                    $before['gateway_ip']
                    !== $after['gateway_ip']
                ) {

                    $changeStatus = 'gateway_changed';

                    break;
                }

                $changeStatus = 'configuration_changed';
            }
        }

        if ($changeStatus !== null) {

            return [
                'status' => $changeStatus,
                'configuration' => null,
            ];
        }

        $selected = $this->select(
            $from,
            $to,
            $configurations
        );

        return [
            'status' => $selected !== null
                ? 'confirmed'
                : 'unknown',
            'configuration' => $selected,
        ];
    }

    public function select(
        int $from,
        int $to,
        array $configurations
    ): ?array {

        if ($to <= $from) {
            return null;
        }

        $selected = null;

        foreach ($configurations as $configuration) {

            $first = (int) $configuration['first_observed'];
            $last = (int) $configuration['last_confirmed'];

            if (
                $first <= $from
                && $last >= $to
            ) {

                // Reject ambiguous overlapping configurations.
                if ($selected !== null) {
                    return null;
                }

                $selected = $configuration;
            }
        }

        return $selected;
    }
}
