<?php

declare(strict_types=1);

namespace OCA\WeatherStation\BackgroundJob;

use OCP\BackgroundJob\TimedJob;
use OCP\AppFramework\Utility\ITimeFactory;
use OCA\WeatherStation\Service\WeatherRecorder;
use OCA\WeatherStation\Service\RainfallConfigurationService;
use Psr\Log\LoggerInterface;
use Throwable;

class CollectWeatherJob extends TimedJob {

    public function __construct(
        ITimeFactory $time,
        private WeatherRecorder $recorder,
        private RainfallConfigurationService $rainfallConfiguration,
        private LoggerInterface $logger
    ) {
        parent::__construct($time);

        $this->setInterval(240);
    }

    protected function run($argument): void {

        try {

            $this->recorder->record();

        } catch (Throwable $e) {

            $this->logger->error(
                'WeatherStation: Historical recording failed.',
                [
                    'app' => 'weatherstation',
                    'exception' => $e,
                ]
            );
        }

        try {

            $this->rainfallConfiguration->refresh();

        } catch (Throwable $e) {

            $this->logger->warning(
                'WeatherStation: Rainfall configuration discovery failed.',
                [
                    'app' => 'weatherstation',
                    'exception' => $e,
                ]
            );
        }
    }
}
