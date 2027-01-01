<?php

namespace Wexample\SymfonyPlatformDs\Routing;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\Config\Loader\LoaderResolverInterface;
use Symfony\Component\DependencyInjection\Config\ContainerParametersResource;
use Symfony\Component\Routing\RouteCollection;
use Wexample\SymfonyPlatformDs\Controller\Pages\AdministrationController;
use Wexample\SymfonyPlatformDs\DependencyInjection\WexampleSymfonyPlatformDsExtension;
use Wexample\SymfonyPlatformDs\Helper\AdministrationRouteHelper;

/**
 * Puts the administration's pages under the address the application gives it —
 * `/accounts` at `/admin/accounts` —, whichever package declared them: one rule
 * of `access_control` covers them, and none is offered to search engines.
 *
 * Without an address there is no administration: every page stays where its
 * package put it, and the home of the section is not routed.
 *
 * It decorates the root routing loader, under symfony-translations' own, which
 * adds the language before the whole.
 */
final class AdministrationRouteLoader implements LoaderInterface
{
    public function __construct(
        private readonly LoaderInterface $inner,
        private readonly ?string $administrationPath,
    ) {
    }

    public function load(
        mixed $resource,
        ?string $type = null
    ): mixed {
        $collection = $this->inner->load($resource, $type);

        if ($collection instanceof RouteCollection) {
            $this->gather($collection);

            // The cached routes depend on the address as on the routing files.
            $collection->addResource(new ContainerParametersResource([
                WexampleSymfonyPlatformDsExtension::PARAMETER_ADMINISTRATION_PATH => $this->administrationPath,
            ]));
        }

        return $collection;
    }

    private function gather(RouteCollection $collection): void
    {
        if (null === $this->administrationPath) {
            $collection->remove(AdministrationController::ROUTE_INDEX);

            return;
        }

        $prefix = '/' . trim($this->administrationPath, '/');
        $routes = AdministrationRouteHelper::findRoutes($collection);
        $routes[AdministrationController::ROUTE_INDEX] = $collection->get(AdministrationController::ROUTE_INDEX);

        foreach (array_filter($routes) as $name => $route) {
            $path = $route->getPath();

            // What a program reaches keeps its address.
            if (str_starts_with($path, '/_')) {
                continue;
            }

            if (AdministrationController::ROUTE_INDEX === $name) {
                $route->setPath($prefix);
            } elseif (! str_starts_with($path, $prefix . '/')) {
                $route->setPath($prefix . $path);
            }

            // Read by symfony-seo, when it is there.
            $route->setOption('robots', 'noindex, nofollow');
        }
    }

    public function supports(
        mixed $resource,
        ?string $type = null
    ): bool {
        return $this->inner->supports($resource, $type);
    }

    public function getResolver(): LoaderResolverInterface
    {
        return $this->inner->getResolver();
    }

    public function setResolver(LoaderResolverInterface $resolver): void
    {
        $this->inner->setResolver($resolver);
    }
}
