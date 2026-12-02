<?php

namespace Splicewire\Beam\Accounts\Tests;

use Illuminate\Support\Facades\DB;
use Splicewire\Beam\Accounts\Models\Team;
use Splicewire\Beam\Accounts\Notify\MembershipDirectory;
use Splicewire\Beam\Notifications\Contracts\AccountsDirectory;
use Splicewire\Beam\Notifications\Recipients\DefaultRecipientResolver;
use Splicewire\Beam\Notifications\Recipients\Kinds\AddressRecipientKind;
use Splicewire\Beam\Notifications\Recipients\UnresolvableRecipientKind;

/**
 * beam-facade 160, this package's half: at a host that declared the teams estate `'absent'`,
 * {@see \Splicewire\Beam\Accounts\Concerns\WiresNotifyRecipients} binds no directory and registers no
 * kind, because {@see MembershipDirectory} would read `beam_memberships` and `beam_teams`, tables
 * that host said it does not carry. `laravel-beam-tenancy` wires the tenant-seat answer on the same
 * predicate; this suite has no beam-tenancy, so it is the "without beam-tenancy's wiring" fixture.
 *
 * The predicate is `estateDeclaredAbsent('migrations')`, and `teams.model` does not enter it: each
 * direction is measured below.
 */
class NotifyRecipientsEstateGateTest extends TestCase
{
    /** @var array<string, mixed> */
    protected array $accountsConfig = ['publish_migrations' => 'absent'];

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        foreach ($this->accountsConfig as $key => $value) {
            $app['config']->set("beam.accounts.{$key}", $value);
        }
    }

    /**
     * Re-boot the application under another estate declaration. Only bindings and config are read
     * after this, so the schema setUp() created on the first boot is not rebuilt.
     *
     * @param  array<string, mixed>  $accountsConfig
     */
    protected function bootWith(array $accountsConfig): void
    {
        $this->accountsConfig = $accountsConfig;
        $this->refreshApplication();
    }

    public function test_an_absent_estate_binds_no_directory_and_registers_neither_kind(): void
    {
        $this->assertFalse(app()->bound(AccountsDirectory::class));
        $this->assertNull(config('beam.notifications.recipient-kinds.to_roles'));
        $this->assertNull(config('beam.notifications.recipient-kinds.to_teams'));

        // The notify package's own kind is untouched: the gate skips this package's writes, nothing else.
        $this->assertSame(AddressRecipientKind::class, config('beam.notifications.recipient-kinds.to'));
    }

    public function test_to_roles_at_an_absent_estate_is_a_wiring_fault_and_never_queries_memberships(): void
    {
        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $thrown = null;

        try {
            app(DefaultRecipientResolver::class)->resolve(['to_roles' => ['owner']], []);
        } catch (UnresolvableRecipientKind $e) {
            $thrown = $e;
        }

        // The path ran: the resolver was reached and refused the key, rather than nothing executing.
        $this->assertInstanceOf(UnresolvableRecipientKind::class, $thrown);
        $this->assertStringContainsString('to_roles', $thrown->getMessage());

        $this->assertSame([], array_values(array_filter(
            $queries,
            fn (string $sql): bool => str_contains($sql, 'beam_memberships'),
        )));
    }

    public function test_the_legacy_register_spelling_of_absent_gates_the_same_way(): void
    {
        $this->bootWith(['register_migrations' => 'absent']);

        $this->assertFalse(app()->bound(AccountsDirectory::class));
        $this->assertNull(config('beam.notifications.recipient-kinds.to_roles'));
    }

    public function test_teams_model_set_to_team_does_not_reopen_an_absent_estate(): void
    {
        $this->bootWith(['publish_migrations' => 'absent', 'teams.model' => Team::class]);

        $this->assertSame(Team::class, config('beam.accounts.teams.model'));
        $this->assertFalse(app()->bound(AccountsDirectory::class));
        $this->assertNull(config('beam.notifications.recipient-kinds.to_roles'));
    }

    public function test_teams_model_false_does_not_close_a_present_estate(): void
    {
        $this->bootWith(['publish_migrations' => false, 'teams.model' => false]);

        $this->assertInstanceOf(MembershipDirectory::class, app(AccountsDirectory::class));
        $this->assertNotNull(config('beam.notifications.recipient-kinds.to_roles'));
    }
}
