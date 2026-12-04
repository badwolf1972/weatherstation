<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Controller;

use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
use OCP\IConfig;
use Psr\Log\LoggerInterface;
use OCA\WeatherStation\Service\WeatherStatisticsService;
use OCA\WeatherStation\Service\PeriodStatisticsService;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Throwable;

class ReportsController extends Controller {

    public function __construct(
        IRequest $request,
        private WeatherStatisticsService $statistics,
        private PeriodStatisticsService $periodStatistics,
        private IConfig $config,
        private LoggerInterface $logger
    ) {
        parent::__construct('weatherstation', $request);
    }

    public function daily(string $date = ''): DataResponse {

        try {

            $timezone = $this->config->getAppValue(
                'weatherstation',
                'station_timezone',
                'UTC'
            );

            $zone = new DateTimeZone($timezone);

            if ($date === '') {

                $date = (new DateTimeImmutable(
                    'now',
                    $zone
                ))->format('Y-m-d');
            }

            $report = $this->statistics
                ->getDailyStatistics(
                    $date,
                    $timezone
                );

            return new DataResponse([
                'success' => true,
                'data' => $report,
            ]);

        } catch (InvalidArgumentException $e) {

            return new DataResponse([
                'success' => false,
                'error' => $e->getMessage(),
            ], 400);

        } catch (Throwable $e) {

            $this->logger->error(
                'WeatherStation: Daily report generation failed.',
                [
                    'app' => 'weatherstation',
                    'exception' => $e,
                ]
            );

            return new DataResponse([
                'success' => false,
                'error' => 'Unable to generate daily weather report.',
            ], 500);
        }
    }

    public function monthly(string $month = ''): DataResponse {

        try {

            $timezone = $this->config->getAppValue(
                'weatherstation',
                'station_timezone',
                'UTC'
            );

            $zone = new DateTimeZone($timezone);

            if ($month === '') {

                $month = (new DateTimeImmutable(
                    'now',
                    $zone
                ))->format('Y-m');
            }

            $report = $this->periodStatistics
                ->getMonthlyStatistics(
                    $month,
                    $timezone
                );

            return new DataResponse([
                'success' => true,
                'data' => $report,
            ]);

        } catch (InvalidArgumentException $e) {

            return new DataResponse([
                'success' => false,
                'error' => $e->getMessage(),
            ], 400);

        } catch (Throwable $e) {

            $this->logger->error(
                'WeatherStation: Monthly report generation failed.',
                [
                    'app' => 'weatherstation',
                    'exception' => $e,
                ]
            );

            return new DataResponse([
                'success' => false,
                'error' => 'Unable to generate monthly weather report.',
            ], 500);
        }
    }
}
