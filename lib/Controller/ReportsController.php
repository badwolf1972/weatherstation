<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Controller;

use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\IRequest;
use OCP\IConfig;
use Psr\Log\LoggerInterface;
use OCA\WeatherStation\Service\WeatherStatisticsService;
use OCA\WeatherStation\Service\PeriodStatisticsService;
use OCA\WeatherStation\Service\SeasonStatisticsService;
use OCA\WeatherStation\Service\AnnualStatisticsService;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Throwable;

class ReportsController extends Controller {

    public function __construct(
        IRequest $request,
        private WeatherStatisticsService $statistics,
        private PeriodStatisticsService $periodStatistics,
        private SeasonStatisticsService $seasonStatistics,
        private AnnualStatisticsService $annualStatistics,
        private IConfig $config,
        private LoggerInterface $logger
    ) {
        parent::__construct('weatherstation', $request);
    }

    #[NoAdminRequired]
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

    #[NoAdminRequired]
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

    #[NoAdminRequired]
    public function seasonal(
        string $year = '',
        string $season = ''
    ): DataResponse {

        try {

            $timezone = $this->config->getAppValue(
                'weatherstation',
                'station_timezone',
                'UTC'
            );

            $hemisphere = $this->config->getAppValue(
                'weatherstation',
                'station_hemisphere',
                'north'
            );

            if ($year === '' && $season === '') {

                $report = $this->seasonStatistics
                    ->getCurrentSeasonStatistics(
                        $hemisphere,
                        $timezone
                    );

            } else {

                if (
                    !preg_match('/^[0-9]{4}$/D', $year)
                    || $season === ''
                ) {
                    throw new InvalidArgumentException(
                        'Supply a valid year and season.'
                    );
                }

                $report = $this->seasonStatistics
                    ->getSeasonStatistics(
                        (int) $year,
                        $season,
                        $hemisphere,
                        $timezone
                    );
            }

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
                'WeatherStation: Seasonal report generation failed.',
                [
                    'app' => 'weatherstation',
                    'exception' => $e,
                ]
            );

            return new DataResponse([
                'success' => false,
                'error' => 'Unable to generate seasonal weather report.',
            ], 500);
        }
    }

    #[NoAdminRequired]
    public function annual(
        string $year = ''
    ): DataResponse {

        try {

            $timezone = $this->config->getAppValue(
                'weatherstation',
                'station_timezone',
                'UTC'
            );

            if ($year === '') {

                $report = $this->annualStatistics
                    ->getCurrentAnnualStatistics(
                        $timezone
                    );

            } else {

                if (!preg_match('/^[0-9]{4}$/D', $year)) {

                    throw new InvalidArgumentException(
                        'Supply a valid reporting year.'
                    );
                }

                $report = $this->annualStatistics
                    ->getAnnualStatistics(
                        (int) $year,
                        $timezone
                    );
            }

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
                'WeatherStation: Annual report generation failed.',
                [
                    'app' => 'weatherstation',
                    'exception' => $e,
                ]
            );

            return new DataResponse([
                'success' => false,
                'error' => 'Unable to generate annual weather report.',
            ], 500);
        }
    }
}
