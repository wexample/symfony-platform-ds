<?php

namespace Wexample\SymfonyPlatformDs\Tests\Unit\Service;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Http\AccessMapInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Wexample\SymfonyDesignSystem\Attribute\MenuItem;
use Wexample\SymfonyDesignSystem\Service\RouteAccessService;
use Wexample\SymfonyDesignSystem\Service\RouteGroupRegistry;
use Wexample\SymfonyPlatformDs\Controller\Pages\AdministrationController;
use Wexample\SymfonyPlatformDs\Service\AdministrationService;

class AdministrationServiceTest extends TestCase
{
    public function testEachReaderHasTheAdministrationOfTheirRights(): void
    {
        $this->assertSame(['accounts', 'articles'], $this->service(['ROLE_ADMIN', 'ROLE_WRITER'])->getRoutes());
        $this->assertSame(['articles'], $this->service(['ROLE_WRITER'])->getRoutes());
        $this->assertSame('/admin', $this->service(['ROLE_WRITER'])->getUrl());
        $this->assertNull($this->service([])->getUrl());
    }

    public function testAPageNotListedStandsUnderItsControllersOwn(): void
    {
        $navigation = $this->service(['ROLE_ADMIN', 'ROLE_WRITER'], 'account')->getSectionNavigation();

        $this->assertSame('/admin', $navigation['href']);
        $this->assertSame([
            ['route' => 'accounts', 'active' => true],
            ['route' => 'articles', 'active' => false],
        ], $navigation['items']);
    }

    public function testItsHomeLightsNoPageAndTheRestOfTheSiteHasNone(): void
    {
        $home = $this->service(['ROLE_WRITER'], AdministrationController::ROUTE_INDEX)->getSectionNavigation();

        $this->assertSame([['route' => 'articles', 'active' => false]], $home['items']);
        $this->assertNull($this->service(['ROLE_ADMIN'], 'home')->getSectionNavigation());
    }

    public function testWithoutAnAddressThereIsNone(): void
    {
        $service = $this->service(['ROLE_ADMIN'], 'accounts', null);

        $this->assertNull($service->getUrl());
        $this->assertNull($service->getSectionNavigation());
    }

    /**
     * @param list<string> $granted
     */
    private function service(array $granted, string $current = 'home', ?string $path = 'admin'): AdministrationService
    {
        $routes = new RouteCollection();

        foreach ([
            'home' => ['/', HomeFixtureController::class . '::index'],
            'articles' => ['/admin/articles', ArticlesFixtureController::class . '::index'],
            'accounts' => ['/admin/accounts', AccountsFixtureController::class . '::index'],
            'account' => ['/admin/accounts/{id}', AccountsFixtureController::class . '::show'],
            AdministrationController::ROUTE_INDEX => ['/admin', AdministrationController::class . '::index'],
        ] as $name => [$address, $controller]) {
            $routes->add($name, new Route($address, ['_controller' => $controller]));
        }

        $generator = new UrlGenerator($routes, new RequestContext());
        $router = $this->createStub(RouterInterface::class);
        $router->method('getRouteCollection')->willReturn($routes);
        $router->method('generate')->willReturnCallback($generator->generate(...));

        $accessMap = $this->createStub(AccessMapInterface::class);
        $accessMap->method('getPatterns')->willReturn([null, null]);
        $decision = $this->createStub(AccessDecisionManagerInterface::class);
        $decision->method('decide')->willReturnCallback(
            static fn (TokenInterface $token, array $attributes): bool => [] !== array_intersect($attributes, $granted)
        );

        $requests = new RequestStack();
        $requests->push(new Request(attributes: ['_route' => $current]));

        return new AdministrationService(
            new RouteGroupRegistry($router),
            new RouteAccessService($router, $requests, $accessMap, $decision, $this->createStub(TokenStorageInterface::class)),
            $router,
            $requests,
            $path,
        );
    }
}

class HomeFixtureController
{
    public function index(): void
    {
    }
}

#[IsGranted('ROLE_ADMIN')]
class AccountsFixtureController
{
    #[MenuItem(MenuItem::GROUP_ADMIN, 10)]
    public function index(): void
    {
    }

    public function show(): void
    {
    }
}

#[IsGranted('ROLE_WRITER')]
class ArticlesFixtureController
{
    #[MenuItem(MenuItem::GROUP_ADMIN, 20)]
    public function index(): void
    {
    }
}
