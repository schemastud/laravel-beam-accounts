<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Spatie\LaravelData\Data;
use Splicewire\Beam\Config\Attributes\ConfigKey;

/**
 * `beam.accounts /demo` (generated with {@see BeamAccountsSection}).
 */
class BeamAccountsDemoConfig extends Data
{
    public function __construct(
        #[Title('Enabled'), Description('Master switch. null (default) = on in every non-production environment, off in production. Set true to allow in a preview deploy — there the login-as links must be signed (the artisan command mints them), so it opens no hole.'), ConfigKey(env: 'ACCOUNT_DEMO_ENABLED')]
        public bool|string|null $enabled,
        #[Title('Login links'), Description('DEMO MODE — may this host publish signed login-as links into a page a guest can load? Ships FALSE, and is the one key a host flips to get one-click demo sign-in on its login screen (beam-facade ticket 172).'), ConfigKey(env: 'ACCOUNT_DEMO_LOGIN_LINKS')]
        public bool|string $login_links,
        #[Title('User picker'), Description('LOG IN AS ANY USER — may the login page offer a typeahead over EVERY user in the system, each result a signed login-as link (owner-review-20261026 ticket 01, S1)? The widest demo door the package has: a guest types a name and becomes that user, demo subject or not.'), ConfigKey(env: 'ACCOUNT_DEMO_USER_PICKER')]
        public bool|string $user_picker,
        #[Title('Login link minutes'), Description('Lifetime in minutes for signed demo login links; rotating APP_KEY invalidates all outstanding links.'), ConfigKey(env: 'ACCOUNT_DEMO_LOGIN_LINK_MINUTES')]
        public int|string $login_link_minutes,
        #[Title('Seed users'), Description('The DemoTeamSeeder\'s seed step is a `demo` step: which environment runs it is the Seeding Scenario\'s choice (config/beam/seed.php, seeding-scenarios 01). `local` includes demo; every environment without a scenario of its name gets `baseline`, which does not.'), ConfigKey(env: 'ACCOUNT_SEED_DEMO_USERS')]
        public bool|string|null $seed_users,
        #[Title('Password'), Description('Deterministic credentials the DemoTeamSeeder provisions and login-as targets.'), ConfigKey(secret: true, env: 'ACCOUNT_DEMO_PASSWORD')]
        public string $password,
        #[Title('Email domain'), Description('Email domain used for demo accounts created by the demo seeder.'), ConfigKey(env: 'ACCOUNT_DEMO_EMAIL_DOMAIN')]
        public string $email_domain,
    ) {
    }
}
