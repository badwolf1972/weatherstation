<?php

declare(strict_types=1);

namespace OCA\WeatherStation\Controller;

use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\IRequest;
use OCP\IConfig;
use OCP\IUserSession;
use OCP\IGroupManager;

class PageController extends Controller {

    public function __construct(
        IRequest $request,
        private IConfig $config,
        private IUserSession $userSession,
        private IGroupManager $groupManager
    ) {
        parent::__construct('weatherstation', $request);
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function index(): TemplateResponse {
        $user = $this->userSession->getUser();
        $isAdmin = $user !== null
            && $this->groupManager->isAdmin($user->getUID());


        return new TemplateResponse(
            'weatherstation',
            'index',
            [
                'isAdmin' => $isAdmin,
                'version' => $this->config->getAppValue(
                    'weatherstation',
                    'installed_version',
                    'unknown'
                ),
            ]
        );
    }
}
