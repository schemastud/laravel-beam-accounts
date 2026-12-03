<?php

namespace Splicewire\Beam\Accounts\Testing\Checkpoints;

use Splicewire\Beam\Accounts\Actions\DemoLoginLinks;
use Splicewire\Beam\Accounts\Database\Seeders\DemoTeamSeeder;
use Splicewire\Beam\Accounts\Facades\BeamAccounts;
use Splicewire\Beam\Accounts\Facades\BeamDemo;
use Splicewire\Beam\Testing\Checkpoint;
use Splicewire\Beam\Testing\CheckpointSubject;

/**
 * The demo subjects can sign in (browser-journeys 16): the starting state for every `account.*` role flow.
 *
 * Seeds {@see DemoTeamSeeder}, which creates the demo users team-agnostically and creates their teams only
 * where `beam_teams` exists. So this checkpoint never needs, and never migrates, the teams estate: at the
 * flagship (teams estate declared absent) it still applies once the seed gate is on (ticket 29's
 * `ACCOUNT_SEED_DEMO_USERS=true` on Browser runs) and seeds users only.
 *
 * Applicability is beam's rule (ticket 04 R7): the seeder's registered gate `beam.accounts.demo.seed_users`
 * must be truthy, otherwise the flow reads as structurally absent. A subject is the signed `login-as` link
 * {@see DemoLoginLinks::for()} mints; null when demo sign-in is off or the subject is unseeded, which the
 * flow helper FAILS on rather than skips.
 */
final class DemoSubjects implements Checkpoint
{
    public function key(): string
    {
        return 'accounts.demo-subjects';
    }

    public function buildsOn(): ?string
    {
        return null;
    }

    public function seeders(): array
    {
        return [DemoTeamSeeder::class];
    }

    public function roles(): array
    {
        return array_values(BeamDemo::keys());
    }

    public function subject(string $role): ?CheckpointSubject
    {
        $url = app(DemoLoginLinks::class)->for($role);

        if ($url === null) {
            return null;
        }

        $userKey = BeamAccounts::userModel()::query()->where('email', BeamDemo::email($role))->value(
            (new (BeamAccounts::userModel()))->getKeyName()
        );

        return $userKey === null ? null : new CheckpointSubject($role, $userKey, $url);
    }
}
