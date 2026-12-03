<?php

use Illuminate\Support\Facades\Schema;
use Splicewire\Beam\Accounts\BeamAccountsServiceProvider;
use Splicewire\Beam\Accounts\Enums\Role;
use Splicewire\Beam\Accounts\Facades\BeamDemo;
use Splicewire\Beam\Accounts\Flows\AccountFlows;
use Splicewire\Beam\Accounts\Models\Team;
use Splicewire\Beam\Accounts\Testing\Checkpoints\DemoSubjects;
use Splicewire\Beam\Accounts\Testing\Checkpoints\DemoTeam;
use Splicewire\Beam\Accounts\Tests\Fixtures\User;
use Splicewire\Beam\Testing\CheckpointEstablisher;
use Splicewire\Beam\Testing\CheckpointSubject;

/*
 * browser-journeys 16: the checkpoints accounts ships, and which flows name them.
 *
 * accounts.demo-subjects (the demo users can sign in) starts every account.* role flow and never needs the
 * teams estate; accounts.demo-team builds on it, starts the teams.* flows, and reads as structurally absent
 * wherever the host declares the teams estate absent (the flagship). The flagship shape below is ticket 29's:
 * estate absent, seed_users explicitly true, and no beam_teams table on disk.
 */

function rebootAccountsForCheckpoints(array $config): void
{
    config($config);
    app()->register(new BeamAccountsServiceProvider(app()), force: true);
}

function establisher(): CheckpointEstablisher
{
    return app(CheckpointEstablisher::class);
}

it('names DemoSubjects on the account role flows, DemoTeam on the teams flows, and nothing on the rest', function () {
    $named = [];
    foreach (AccountFlows::flows() as $declaration) {
        $named[$declaration->key] = $declaration->checkpoint;
    }

    expect($named)->toBe([
        'auth' => null,
        'auth.login' => null,
        'auth.register' => null,
        'auth.forgot-password' => null,
        'account' => null,
        'account.profile' => DemoSubjects::class,
        'account.security' => DemoSubjects::class,
        'account.security.two-factor' => DemoSubjects::class,
        'account.security.passkeys' => DemoSubjects::class,
        'teams' => null,
        'teams.team-of-one' => DemoTeam::class,
        'teams.invitation-accept' => DemoTeam::class,
    ]);
});

it('declares no flow role its checkpoint cannot sign in (the roles-subset check 08 deferred)', function () {
    foreach (AccountFlows::flows() as $declaration) {
        establisher()->assertCoversRoles($declaration);
    }

    expect(app(DemoSubjects::class)->roles())->toBe(array_values(BeamDemo::keys()));
});

it('keeps the account checkpoint applicable at a teams-absent host that opted in, and the teams one absent', function () {
    rebootAccountsForCheckpoints([
        'beam.accounts.register_migrations' => 'absent',
        'beam.accounts.demo.seed_users' => true,
    ]);

    expect(establisher()->absence(DemoSubjects::class))->toBeNull()
        ->and(establisher()->absence(DemoTeam::class))
        ->toBe("accounts.demo-team needs the teams estate (this host declares beam.accounts.register_migrations / publish_migrations 'absent')");
});

it('reads both checkpoints as absent, naming the gate, when demo seeding is off', function () {
    rebootAccountsForCheckpoints([
        'beam.accounts.publish_migrations' => true,
        'beam.accounts.demo.seed_users' => false,
    ]);

    expect(establisher()->absence(DemoSubjects::class))->toBe('accounts.demo-subjects needs beam.accounts.demo.seed_users')
        ->and(establisher()->absence(DemoTeam::class))->toBe('accounts.demo-subjects needs beam.accounts.demo.seed_users');
});

it('establishes the demo subjects at the flagship shape without ever creating beam_teams', function () {
    Schema::dropIfExists((new Team)->getTable());
    rebootAccountsForCheckpoints([
        'beam.accounts.register_migrations' => 'absent',
        'beam.accounts.demo.seed_users' => true,
    ]);

    $subject = establisher()->establish(DemoSubjects::class, Role::Owner->value);

    $owner = User::where('email', BeamDemo::email(Role::Owner->value))->first();

    expect($subject)->toBeInstanceOf(CheckpointSubject::class)
        ->and($owner)->not->toBeNull()
        ->and($subject->userKey)->toBe($owner->getKey())
        ->and($subject->signInUrl)->toContain('/login-as')->toContain('signature=')
        ->and(Schema::hasTable((new Team)->getTable()))->toBeFalse();
});

it('establishes the demo team, seeding once, where the estate is present', function () {
    rebootAccountsForCheckpoints([
        'beam.accounts.publish_migrations' => true,
        'beam.accounts.demo.seed_users' => true,
    ]);

    $subject = establisher()->establish(DemoTeam::class, Role::Owner->value);
    $owner = User::where('email', BeamDemo::email(Role::Owner->value))->first();

    expect($subject->userKey)->toBe($owner->getKey())
        ->and(User::where('email', BeamDemo::email(Role::Owner->value))->count())->toBe(1)
        ->and(Team::query()->exists())->toBeTrue();
});

/*
 * Two tests branching from one checkpoint (ticket 16, done-when 2). The first mutates what accounts.demo-team
 * established; the second asserts the established state is intact. Run them forward and with --order-by=reverse.
 *
 * What makes the order not matter, stated plainly: every test starts on a fresh database (here an in-memory
 * sqlite per test; on a host, RefreshDatabase on the Browser mount), and the establisher re-runs the chain's
 * seeders on every call, caching nothing between tests. So B not seeing A's change is the reset's doing; the
 * checkpoint's part is that each branch's starting state exists whichever test runs first. Each branch asserts
 * the empty database before establishing, so neither can pass by leaning on the other's seeding.
 */
describe('two tests from one checkpoint', function () {
    beforeEach(fn () => rebootAccountsForCheckpoints([
        'beam.accounts.publish_migrations' => true,
        'beam.accounts.demo.seed_users' => true,
    ]));

    it('branch A: establishes the demo team as the owner, then mutates the established state', function () {
        expect(User::query()->count())->toBe(0)->and(Team::query()->count())->toBe(0);

        $subject = establisher()->establish(DemoTeam::class, Role::Owner->value);

        expect($subject->userKey)->toBe(User::where('email', BeamDemo::email(Role::Owner->value))->value('id'));

        User::where('email', BeamDemo::email(Role::Member->value))->delete();
        Team::query()->update(['name' => 'mutated by branch A']);

        expect(User::where('email', BeamDemo::email(Role::Member->value))->exists())->toBeFalse()
            ->and(Team::where('name', 'mutated by branch A')->exists())->toBeTrue();
    });

    it('branch B: establishes the demo team as a member and finds it as established, untouched by branch A', function () {
        expect(User::query()->count())->toBe(0)->and(Team::query()->count())->toBe(0);

        $subject = establisher()->establish(DemoTeam::class, Role::Member->value);

        foreach (BeamDemo::keys() as $role) {
            expect(User::where('email', BeamDemo::email($role))->count())->toBe(1);
        }

        expect($subject->userKey)->toBe(User::where('email', BeamDemo::email(Role::Member->value))->value('id'))
            ->and(Team::query()->exists())->toBeTrue()
            ->and(Team::where('name', 'mutated by branch A')->exists())->toBeFalse();
    });
});

it('yields no subject for an unseeded role rather than a link to nobody', function () {
    rebootAccountsForCheckpoints(['beam.accounts.demo.seed_users' => true]);

    expect(app(DemoSubjects::class)->subject(Role::Owner->value))->toBeNull();
});
