<?php

namespace Wexample\SymfonyPlatformDs\Tests\Unit\Routing;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Wexample\SymfonyDesignSystem\Attribute\MenuItem;
use Wexample\SymfonyPlatformDs\Controller\Pages\AdministrationController;
use Wexample\SymfonyPlatformDs\Routing\AdministrationRouteLoader;

class AdministrationRouteLoaderTest extends TestCase
{
    public function testThePagesDeclaredAreGatheredWithThoseOfTheirController(): void
    {
        $routes = $this->load('admin');

        $this->assertSame('/admin', $routes->get(AdministrationController::ROUTE_INDEX)->getPath());
        $this->assertSame('/admin/mails/', $routes->get('mails_index')->getPath());
        $this->assertSame('/admin/mails/{id}', $routes->get('mails_show')->getPath());
        $this->assertSame('noindex, nofollow', $routes->get('mails_show')->getOption('robots'));
        // There already, it is not put there twice.
        $this->assertSame('/admin/mails/sent', $routes->get('mails_sent')->getPath());
    }

    public function testEveryOtherRouteKeepsItsAddress(): void
    {
        $routes = $this->load('admin');

        $this->assertSame('/_api/mails', $routes->get('mails_api')->getPath());
        $this->assertSame('/shop', $routes->get('shop_index')->getPath());
        $this->assertNull($routes->get('shop_index')->getOption('robots'));
    }

    public function testWithoutAnAddressThereIsNoAdministration(): void
    {
        $routes = $this->load(null);

        $this->assertNull($routes->get(AdministrationController::ROUTE_INDEX));
        $this->assertSame('/mails/', $routes->get('mails_index')->getPath());
    }

    private function load(?string $path): RouteCollection
    {
        $collection = new RouteCollection();
        $add = static fn (string $name, string $path, string $controller) => $collection->add($name, new Route($path, ['_controller' => $controller]));
        $add(AdministrationController::ROUTE_INDEX, '/administration', AdministrationController::class . '::index');
        $add('mails_index', '/mails/', MailsFixtureController::class . '::index');
        $add('mails_show', '/mails/{id}', MailsFixtureController::class . '::show');
        $add('mails_sent', '/admin/mails/sent', MailsFixtureController::class . '::show');
        $add('mails_api', '/_api/mails', MailsFixtureController::class . '::show');
        $add('shop_index', '/shop', ShopFixtureController::class . '::index');

        $inner = $this->createStub(LoaderInterface::class);
        $inner->method('load')->willReturn($collection);

        return (new AdministrationRouteLoader($inner, $path))->load('kernel::loadRoutes', 'service');
    }
}

class MailsFixtureController
{
    #[MenuItem('mail')]
    #[MenuItem(MenuItem::GROUP_ADMIN, 30)]
    public function index(): void
    {
    }

    public function show(): void
    {
    }
}

class ShopFixtureController
{
    #[MenuItem('shop')]
    public function index(): void
    {
    }
}
