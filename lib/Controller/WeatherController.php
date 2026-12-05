<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Controller;

use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\IRequest;
use OCA\WeatherStation\Service\EcowittService;

class WeatherController extends Controller {

    public function __construct(
        IRequest $request,
        private EcowittService $ecowitt
    ) {
        parent::__construct('weatherstation', $request);
    }

    #[NoAdminRequired]
    public function live(): DataResponse {
        try {
            return new DataResponse([
                'success' => true,
                'timestamp' => time(),
                'data' => $this->ecowitt->getLiveData(),
            ]);
        } catch (\RuntimeException $e) {
            return new DataResponse([
                'success' => false,
                'error' => $e->getMessage(),
            ], 503);
        }
    }

    #[NoAdminRequired]
    public function gateway(): DataResponse {
        try {
            return new DataResponse([
                'success' => true,
                'data' => $this->ecowitt->getVersion(),
            ]);
        } catch (\RuntimeException $e) {
            return new DataResponse([
                'success' => false,
                'error' => $e->getMessage(),
            ], 503);
        }
    }

    #[NoAdminRequired]
    public function sensors(): DataResponse {
        try {
            return new DataResponse([
                'success' => true,
                'data' => $this->ecowitt->getSensors(),
            ]);
        } catch (\RuntimeException $e) {
            return new DataResponse([
                'success' => false,
                'error' => $e->getMessage(),
            ], 503);
        }
    }
}
