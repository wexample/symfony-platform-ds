<?php

namespace Wexample\SymfonyPlatformDs\Service;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;
use Wexample\SymfonyDesignSystem\Attribute\MenuItem;
use Wexample\SymfonyDesignSystem\Interface\SectionNavigationProviderInterface;
use Wexample\SymfonyDesignSystem\Service\RouteAccessService;
use Wexample\SymfonyDesignSystem\Service\RouteGroupRegistry;
use Wexample\SymfonyPlatformDs\Controller\Pages\AdministrationController;
use Wexample\SymfonyPlatformDs\Helper\AdministrationRouteHelper;

/**
 * The administration: the pages declaring themselves of it
 * (`#[MenuItem(MenuItem::GROUP_ADMIN)]`), whatever package they come from,
 * gathered in one section for whoever may open at least one of them.
 *
 * It grants nothing: each page keeps its own right, and what the reader sees of
 * the administration is the pages they may open.
 */
final readonly class AdministrationService implements SectionNavigationProviderInterface
{
    private const string TRANSLATIONS = 'WexampleSymfonyPlatformDsBundle.common.administration::';

    public function __construct(
        private RouteGroupRegistry $routeGroups,
        private RouteAccessService $routeAccess,
        private RouterInterface $router,
        private RequestStack $requestStack,
        private ?string $administrationPath,
    ) {
    }

    /**
     * The pages the reader may open, in the order they declared.
     *
     * @return list<string> route names
     */
    public function getRoutes(): array
    {
        if (null === $this->administrationPath) {
            return [];
        }

        return array_values(array_filter(
            $this->getDeclaredRoutes(),
            fn (string $route): bool => $this->routeAccess->canOpen($route)
        ));
    }

    /**
     * @return string|null null for a reader with no page of it to open
     */
    public function getUrl(): ?string
    {
        return $this->getRoutes() ? $this->router->generate(AdministrationController::ROUTE_INDEX) : null;
    }

    public function getSectionNavigation(): ?array
    {
        $request = $this->requestStack->getCurrentRequest();
        $current = $request?->attributes->get('_route');

        if (null === $this->administrationPath || ! $current) {
            return null;
        }

        $declared = $this->getDeclaredRoutes();
        $lit = in_array($current, $declared, true) ? $current : $this->findSibling($current, $declared);

        if (null === $lit && AdministrationController::ROUTE_INDEX !== $current) {
            return null;
        }

        return [
            'label' => self::TRANSLATIONS . 'label',
            'href' => $this->router->generate(AdministrationController::ROUTE_INDEX),
            'back' => [
                'href' => $request->getBasePath() . '/',
                'label' => self::TRANSLATIONS . 'back',
            ],
            'items' => array_map(
                static fn (string $route): array => ['route' => $route, 'active' => $route === $lit],
                $this->getRoutes()
            ),
        ];
    }

    /**
     * The entry a page is under: one account is not listed, and stands under
     * the accounts, whose controller serves both.
     *
     * @param list<string> $declared
     */
    private function findSibling(string $current, array $declared): ?string
    {
        $routes = $this->router->getRouteCollection();
        $controller = AdministrationRouteHelper::getControllerClass($routes->get($current));

        foreach ($declared as $route) {
            if (null !== $controller && $controller === AdministrationRouteHelper::getControllerClass($routes->get($route))) {
                return $route;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function getDeclaredRoutes(): array
    {
        return $this->routeGroups->getGroup(MenuItem::class, MenuItem::GROUP_ADMIN);
    }
}
