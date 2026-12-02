<?php

namespace Splicewire\Beam\Accounts\Tests\Doctor;

use Rushing\Doctor\DoctorStatus;
use Splicewire\Beam\Accounts\Doctor\TeamScopeWiringAudit;
use Splicewire\Beam\Accounts\Tests\TestCase;
use Splicewire\Beam\Doctor\BeamDoctorManifest;

class TeamScopeWiringRegistrationTest extends TestCase
{
    public function test_an_unwired_host_still_registers_the_advisory_audit(): void
    {
        $registrations = array_values(array_filter(
            $this->app->make(BeamDoctorManifest::class)->registrations(),
            static fn ($registration): bool => $registration->audit === TeamScopeWiringAudit::class,
        ));

        self::assertCount(1, $registrations);
        self::assertFalse($registrations[0]->gate);
        self::assertSame(DoctorStatus::Fail, $this->app->make(TeamScopeWiringAudit::class)->run()[0]->status);
    }
}
