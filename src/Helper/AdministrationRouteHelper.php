<?php

namespace Wexample\SymfonyPlatformDs\Helper;

use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Wexample\SymfonyDesignSystem\Attribute\MenuItem;
use Wexample\SymfonyHelpers\Helper\RouteHelper;

/**
 * Which routes are the administration's: those of every controller having one
 * page in the group. One account goes with the accounts, without saying so.
 */
final class AdministrationRouteHelper
{
    /**
     * @return array<string, Route> by route name
     */
    public static function findRoutes(RouteCollection $routes): array
    {
        $controllers = [];

        foreach ($routes as $route) {
            $method = RouteHelper::resolveMethodReflection($route->getDefault('_controller'));

            foreach ($method?->getAttributes(MenuItem::class) ?? [] as $attribute) {
                if (MenuItem::GROUP_ADMIN === $attribute->newInstance()->group) {
                    $controllers[self::getControllerClass($route)] = true;
                }
            }
        }

        return array_filter(
            $routes->all(),
            static fn (Route $route): bool => isset($controllers[self::getControllerClass($route) ?? ''])
        );
    }

    public static function getControllerClass(?Route $route): ?string
    {
        $controller = $route?->getDefault('_controller');

        return is_string($controller) ? explode('::', $controller, 2)[0] : null;
    }
}
