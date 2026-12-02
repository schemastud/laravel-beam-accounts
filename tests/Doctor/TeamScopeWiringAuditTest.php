<?php

namespace Splicewire\Beam\Accounts\Tests\Doctor;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Routing\Router;
use PHPUnit\Framework\TestCase;
use Rushing\Doctor\DoctorStatus;
use Splicewire\Beam\Accounts\Doctor\TeamScopeWiringAudit;
use Splicewire\Beam\Accounts\Http\Middleware\SetCurrentTeamPermissions;

class TeamScopeWiringAuditTest extends TestCase
{
    private const BOOTSTRAPPER = 'Splicewire\\Beam\\Tenancy\\PermissionsTenancyBootstrapper';

    private const EVENT = 'Stancl\\Tenancy\\Events\\TenancyInitialized';

    private const LISTENER = 'Stancl\\Tenancy\\Listeners\\BootstrapTenancy';

    private function finding(array $web = [], bool $configured = false, mixed $listener = null): mixed
    {
        $container = new Container;
        $events = new Dispatcher($container);
        $router = new Router($events, $container);
        $router->middlewareGroup('web', $web);
        $config = new Repository(['tenancy' => ['bootstrappers' => $configured ? [self::BOOTSTRAPPER] : []]]);
        if ($listener !== null) {
            $events->listen(self::EVENT, $listener);
        }

        return (new TeamScopeWiringAudit($router, $config, $events))->run()[0];
    }

    private function makeBootstrapperAutoloadable(): void
    {
        spl_autoload_register(static function (string $class): void {
            if ($class === self::BOOTSTRAPPER) {
                require __DIR__.'/../Fixtures/TeamScopeBootstrapper.php';
            }
        });
    }

    public function test_zero_adapters_is_a_failure_explaining_silent_denial(): void
    {
        $finding = $this->finding();
        self::assertSame(DoctorStatus::Fail, $finding->status);
        self::assertStringContainsString('AUTHORIZES NOTHING', $finding->detail);
    }

    public function test_web_alias_binds_scope(): void
    {
        self::assertSame(DoctorStatus::Pass, $this->finding(['splicewire.team'])->status);
    }

    public function test_web_class_binds_scope(): void
    {
        self::assertSame(DoctorStatus::Pass, $this->finding([SetCurrentTeamPermissions::class])->status);
    }

    public function test_tenancy_requires_an_autoloadable_bootstrapper_and_the_handle_listener(): void
    {
        // Keep the unavailable and autoloadable states together: PHP cannot unload a class.
        self::assertFalse(class_exists(self::BOOTSTRAPPER));
        self::assertSame(DoctorStatus::Fail, $this->finding([], true, self::LISTENER)->status);
        $this->makeBootstrapperAutoloadable();
        self::assertSame(DoctorStatus::Fail, $this->finding([], true)->status);
        foreach ([self::LISTENER, self::LISTENER.'@handle', [self::LISTENER, 'handle']] as $listener) {
            self::assertSame(DoctorStatus::Pass, $this->finding([], true, $listener)->status);
        }
        foreach ([self::LISTENER.'@unrelated', [self::LISTENER, 'unrelated']] as $listener) {
            self::assertSame(DoctorStatus::Fail, $this->finding([], true, $listener)->status);
        }
        self::assertSame(DoctorStatus::Warn, $this->finding(['splicewire.team'], true, self::LISTENER)->status);
    }
}
