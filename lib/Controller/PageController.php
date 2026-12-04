<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Controller;

use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\IRequest;
use OCP\IConfig;

class PageController extends Controller {

    public function __construct(
        IRequest $request,
        private IConfig $config
    ) {
        parent::__construct('weatherstation', $request);
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function index(): TemplateResponse {

        return new TemplateResponse(
            'weatherstation',
            'index',
            [
                'version' => $this->config->getAppValue(
                    'weatherstation',
                    'installed_version',
                    'unknown'
                ),
            ]
        );
    }
}
