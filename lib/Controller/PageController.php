<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Controller;

use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\IRequest;

class PageController extends Controller {

    public function __construct(IRequest $request) {
        parent::__construct('weatherstation', $request);
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function index(): TemplateResponse {
        return new TemplateResponse(
            'weatherstation',
            'index'
        );
    }
}
