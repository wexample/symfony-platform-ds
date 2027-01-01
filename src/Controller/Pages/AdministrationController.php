<?php

namespace Wexample\SymfonyPlatformDs\Controller\Pages;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Wexample\SymfonyHelpers\Attribute\RouteDescription;
use Wexample\SymfonyLoader\Controller\AbstractPagesController;
use Wexample\SymfonyPlatformDs\Service\AdministrationService;
use Wexample\SymfonyPlatformDs\Traits\SymfonyPlatformDsBundleClassTrait;

/**
 * The home of the administration: the pages the reader may open, each as it
 * tells itself. Refused to whoever may open none. Its address is the
 * application's to give (AdministrationRouteLoader), and without one it is not
 * routed.
 */
final class AdministrationController extends AbstractPagesController
{
    use SymfonyPlatformDsBundleClassTrait;

    final public const string ROUTE_INDEX = 'administration_index';

    #[RouteDescription('The administration: the pages the application is run from.')]
    #[Route(path: '/administration', name: self::ROUTE_INDEX)]
    public function index(AdministrationService $administration): Response
    {
        if (! $administration->getRoutes()) {
            throw $this->createAccessDeniedException();
        }

        return $this->renderPage('index');
    }
}
