<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Controller;

use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\IRequest;
use OCP\IConfig;
use Psr\Log\LoggerInterface;
use OCA\WeatherStation\Service\RainfallHistoryService;
use OCA\WeatherStation\Service\RainfallCalculator;
use OCA\WeatherStation\Service\RainfallAggregator;
use InvalidArgumentException;
use DateTimeZone;
use Throwable;

class RainfallHistoryController extends Controller {

    public function __construct(
        IRequest $request,
        private RainfallHistoryService $history,
        private RainfallCalculator $calculator,
        private RainfallAggregator $aggregator,
        private IConfig $config,
        private LoggerInterface $logger
    ) {
        parent::__construct('weatherstation', $request);
    }

    #[NoAdminRequired]
    public function index(
        int $from = 0,
        int $to = 0,
        string $resolution = 'auto'
    ): DataResponse {

        if ($to === 0) {
            $to = time();
        }

        if ($from === 0) {
            $from = $to - 86400;
        }

        try {

            if ($from < 0 || $to <= $from
                || $to - $from > 366 * 86400) {

                throw new InvalidArgumentException(
                    'Invalid rainfall history date range.'
                );
            }

            $seconds = match ($resolution) {

                'hourly' => 3600,
                'daily' => 86400,

                'auto' => ($to - $from <= 7 * 86400)
                    ? 3600
                    : 86400,

                default => throw new InvalidArgumentException(
                    'Unsupported rainfall resolution.'
                ),
            };

            if ($seconds === 3600
                && $to - $from > 31 * 86400) {

                throw new InvalidArgumentException(
                    'Hourly rainfall history is limited to 31 days.'
                );
            }

            $timezone = $this->config->getAppValue(
                'weatherstation',
                'station_timezone',
                'UTC'
            );

            new DateTimeZone($timezone);

            $data = $this->history->getReadings(
                $from,
                $to
            );

            $series = [];

            foreach (['traditional', 'piezo'] as $type) {

                $points = $this->calculator->calculateHistoricalSeries(
                    $data['readings'][$type],
                    $data['baseline'][$type],
                    $data['configurations']
                );

                $series[$type] = $this->aggregator->aggregate(
                    $points,
                    $from,
                    $to,
                    $seconds,
                    $timezone
                );
            }

            return new DataResponse([
                'success' => true,
                'data' => [
                    'from' => $from,
                    'to' => $to,
                    'resolution' => $seconds,
                    'timezone' => $timezone,
                    'unit' => 'mm',
                    'rate_unit' => 'mm/h',
                    'series' => $series,
                ],
            ]);

        } catch (InvalidArgumentException $e) {

            return new DataResponse([
                'success' => false,
                'error' => $e->getMessage(),
            ], 400);

        } catch (Throwable $e) {

            $this->logger->error(
                'WeatherStation: Rainfall history query failed.',
                [
                    'app' => 'weatherstation',
                    'exception' => $e,
                ]
            );

            return new DataResponse([
                'success' => false,
                'error' => 'Unable to retrieve rainfall history.',
            ], 500);
        }
    }
}
