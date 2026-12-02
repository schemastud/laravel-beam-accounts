<?php

namespace Splicewire\Beam\Accounts\Doctor;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Routing\Router;
use Rushing\Doctor\DoctorAudit;
use Rushing\Doctor\Finding;
use Splicewire\Beam\Accounts\Http\Middleware\SetCurrentTeamPermissions;

/** Reports the host's team-scope wiring, including an empty adapter population. */
class TeamScopeWiringAudit implements DoctorAudit
{
    public const CHECK = 'beam-accounts.team-scope-wiring';

    // Soft dependency: accounts must not require the tenancy package.
    private const BOOTSTRAPPER = 'Splicewire\\Beam\\Tenancy\\PermissionsTenancyBootstrapper';

    private const EVENT = 'Stancl\\Tenancy\\Events\\TenancyInitialized';

    private const LISTENER = 'Stancl\\Tenancy\\Listeners\\BootstrapTenancy';

    public function __construct(
        private readonly Router $router,
        private readonly Repository $config,
        private readonly Dispatcher $events,
    ) {}

    /** @return list<Finding> */
    public function run(): array
    {
        $adapters = [];
        $web = $this->router->getMiddlewareGroups()['web'] ?? [];
        if (in_array('splicewire.team', $web, true) || in_array(SetCurrentTeamPermissions::class, $web, true)) {
            $adapters[] = '`splicewire.team` in the web middleware group';
        }

        if (in_array(self::BOOTSTRAPPER, (array) $this->config->get('tenancy.bootstrappers', []), true)
            && class_exists(self::BOOTSTRAPPER)
            && $this->hasBootstrapListener()) {
            $adapters[] = 'beam-tenancy PermissionsTenancyBootstrapper';
        }

        return match (count($adapters)) {
            0 => [Finding::fail(self::CHECK,
                'No team-scope adapter is wired: this host AUTHORIZES NOTHING, silently. '
                .'The permission registrar stays unscoped and team owners resolve no team roles. '
                .'Add splicewire.team to the web middleware group, or install and configure '
                .'beam-tenancy PermissionsTenancyBootstrapper with the TenancyInitialized -> '
                .'BootstrapTenancy@handle listener. Config alone is not active wiring.')],
            1 => [Finding::pass(self::CHECK, 'Team scope is bound by '.$adapters[0].'.')],
            default => [Finding::warn(self::CHECK,
                'Both team-scope adapters are wired: '.implode(' and ', $adapters)
                .'. Keep the adapter that matches the host tenancy posture; duplicate scope writes can conflict.')],
        };
    }

    private function hasBootstrapListener(): bool
    {
        if (! method_exists($this->events, 'getRawListeners')) {
            return false;
        }

        foreach ($this->events->getRawListeners()[self::EVENT] ?? [] as $listener) {
            if (is_string($listener)) {
                [$class, $method] = array_pad(explode('@', $listener, 2), 2, 'handle');
            } elseif (is_array($listener) && count($listener) === 2) {
                $class = is_object($listener[0]) ? get_class($listener[0]) : $listener[0];
                $method = $listener[1];
            } else {
                continue;
            }

            if ($class === self::LISTENER && $method === 'handle' && class_exists(self::LISTENER)) {
                return true;
            }
        }

        return false;
    }
}
