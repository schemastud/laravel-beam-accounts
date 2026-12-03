<?php

namespace Splicewire\Beam\Accounts\Testing\Checkpoints;

use Splicewire\Beam\Accounts\BeamAccountsServiceProvider;
use Splicewire\Beam\Accounts\Database\Seeders\DemoTeamSeeder;
use Splicewire\Beam\Testing\Checkpoint;
use Splicewire\Beam\Testing\CheckpointSubject;
use Splicewire\Beam\Testing\ChecksApplicability;

/**
 * The demo subjects sit in their demo teams (browser-journeys 16): the starting state for the `teams.*`
 * flows. Builds on {@see DemoSubjects}; its seeder is the same {@see DemoTeamSeeder}, which the establisher
 * runs once, and which creates the teams because this checkpoint only applies where the estate exists.
 *
 * DISCLOSED DEVIATION from ticket 04 R7 (lead ruling 2026-12-03): applicable needs one more fact than
 * "classes exist, seed gates on, parent applies": the host must not declare the teams estate absent
 * ({@see BeamAccountsServiceProvider::estateDeclaredPresent()} for `migrations`). R7 alone no longer
 * yields absence at the flagship, because ticket 29 turns the seed gate on there for Browser runs
 * (flagship d97bcf03d `scripts/test-isolated-db.sh:70`). The fact read is a declaration, not a schema
 * probe, so reading it never migrates anything.
 */
final class DemoTeam implements Checkpoint, ChecksApplicability
{
    public function key(): string
    {
        return 'accounts.demo-team';
    }

    public function buildsOn(): ?string
    {
        return DemoSubjects::class;
    }

    public function seeders(): array
    {
        return [DemoTeamSeeder::class];
    }

    public function roles(): array
    {
        return app(DemoSubjects::class)->roles();
    }

    public function subject(string $role): ?CheckpointSubject
    {
        return app(DemoSubjects::class)->subject($role);
    }

    public function absentBecause(): ?string
    {
        return BeamAccountsServiceProvider::estateDeclaredPresent('migrations')
            ? null
            : "the teams estate (this host declares beam.accounts.register_migrations / publish_migrations 'absent')";
    }
}
