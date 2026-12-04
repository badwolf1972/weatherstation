<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Controller;

use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
use OCA\WeatherStation\Service\HistoryService;
use Psr\Log\LoggerInterface;
use InvalidArgumentException;
use Throwable;

class HistoryController extends Controller {

    public function __construct(
        IRequest $request,
        private HistoryService $history,
        private LoggerInterface $logger
    ) {
        parent::__construct('weatherstation', $request);
    }

    public function index(
        string $metric = 'outdoor_temp',
        int $from = 0,
        int $to = 0
    ): DataResponse {

        if ($to === 0) {
            $to = time();
        }

        if ($from === 0) {
            $from = $to - 86400;
        }

        try {

            return new DataResponse([
                'success' => true,
                'data' => $this->history->getHistory(
                    $metric,
                    $from,
                    $to
                ),
            ]);

        } catch (InvalidArgumentException $e) {

            return new DataResponse([
                'success' => false,
                'error' => $e->getMessage(),
            ], 400);

        } catch (Throwable $e) {

            $this->logger->error(
                'WeatherStation: Historical query failed.',
                [
                    'app' => 'weatherstation',
                    'exception' => $e,
                ]
            );

            return new DataResponse([
                'success' => false,
                'error' => 'Unable to retrieve historical data.',
            ], 500);
        }
    }
}
