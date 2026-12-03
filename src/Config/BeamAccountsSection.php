<?php

namespace Splicewire\Beam\Accounts\Config;

use Schemastud\DataSchemas\Attributes\Description;
use Schemastud\DataSchemas\Attributes\Title;
use Splicewire\Beam\Config\Attributes\ConfigKey;
use Splicewire\Beam\Config\Attributes\ConfigRoot;
use Splicewire\Beam\Config\ConfigSection;
use Spatie\LaravelData\Optional;

/**
 * The `beam.accounts` Config Section (ADR-0245), generated from the package config.
 *
 */
#[ConfigRoot(root: 'beam.accounts', title: 'Beam accounts', description: 'Authentication, account access, teams, API tokens and operator account settings.')]
class BeamAccountsSection extends ConfigSection
{
    public function __construct(
        #[Title('Guard'), Description('The session guard the account surface runs on. Satellites are session/cookie consumer apps — the token \'api\' guard is a separate, opt-in door (issue 07).'), ConfigKey]
        public string $guard,
        #[Title('User model'), Description('The Authenticatable model registrations create and the profile surface edits. null falls back to the default auth provider model.'), ConfigKey]
        public mixed $user_model,
        #[Title('Tenant user model'), Description('The tenant-side (per-tenant replica) user model the central User syncs into, as a SyncMaster. The base User names it via config rather than importing a host class, so beam-accounts stays host-agnostic (ADR-0138).'), ConfigKey]
        public mixed $tenant_user_model,
        #[Title('Register routes'), Description('Register the package\'s settings routes (profile/security). Turn off if the host wants to wire the macro itself.'), ConfigKey(env: 'ACCOUNT_REGISTER_ROUTES')]
        public bool|string $register_routes,
        #[Title('Central migration fallback'), Description('Register published teams/ and tenant/ migrations on the central connection when beam-tenancy is absent. Hosts with their own tenancy migration routing set false; shared/ paths and stub publishing are unaffected. Default preserves single-host use.'), ConfigKey]
        public bool $central_migration_fallback,
        #[Title('Publish auth migrations'), Description('Gate what configurePackage() declares via ->hasMigrations(). These control PUBLISH (vendor:publish / splicewire:beam:install) — copying a .stub onto the host\'s disk — and never runtime registration, which publish-only stubs do not do regardless of these flags.'), ConfigKey(env: 'ACCOUNT_PUBLISH_AUTH_MIGRATIONS')]
        public bool|string $publish_auth_migrations,
        #[Title('Publish migrations'), Description('Controls publishing the package migration stubs to the host project.'), ConfigKey(env: 'ACCOUNT_PUBLISH_MIGRATIONS')]
        public bool|string $publish_migrations,
        #[Title('Legacy register auth migrations'), Description('Deprecated compatibility key read by the migration publishing gate. The ACCOUNT_REGISTER_AUTH_MIGRATIONS environment fallback is also supported; use ACCOUNT_PUBLISH_AUTH_MIGRATIONS.'), ConfigKey]
        public bool|string|Optional $register_auth_migrations,
        #[Title('Legacy register migrations'), Description('Deprecated compatibility key read by the migration publishing gate. The ACCOUNT_REGISTER_MIGRATIONS environment fallback is also supported; use ACCOUNT_PUBLISH_MIGRATIONS.'), ConfigKey]
        public bool|string|Optional $register_migrations,
        #[Title('Bootstrap Fortify'), Description('Registers Fortify authentication actions and rate limiters. Disable this when the host provides its own authentication stack.'), ConfigKey(env: 'ACCOUNT_BOOTSTRAP_FORTIFY')]
        public bool|string $bootstrap_fortify,
        #[Title('Doors'), Description('Who may become a user here (purchase-walkthrough M10, rule BUY-9), declared ONCE. `Doors\AccountDoors` decides every door from it and is the only central User create. Fortify\'s registration feature follows `registration` (a closed door mounts no route).'), ConfigKey]
        public BeamAccountsDoorsConfig $doors,
        #[Title('Password reset URL'), Description('Where the reset-link email points, carrying the broker token + email in the query string. A host that resets in an SPA declares its page here (e.g. the flagship\'s `/ui/reset-password`). Unset → the named `password.reset` page (Fortify\'s), else `/reset-password` on the app URL.'), ConfigKey(env: 'PASSWORD_RESET_URL')]
        public ?string $password_reset_url,
        #[Title('Routes'), Description('Prefix + route middleware for the settings surface.'), ConfigKey]
        public BeamAccountsRoutesConfig $routes,
        #[Title('API root'), Description('The URI root the account-tier REST survivors mount under — tokens (reveal-once mint + lifecycle), members (role change + remove), invitations (send/resend/revoke).'), ConfigKey(env: 'ACCOUNT_API_ROOT')]
        public string $api_root,
        #[Title('Personal team name'), Description('Name given to the personal team provisioned on registration. {name} is the user\'s name.'), ConfigKey]
        public string $personal_team_name,
        #[Title('Permissions'), Description('The permission schema this host is committed to — the declared half of a pairing this package ships both sides of and binds NEITHER.'), ConfigKey]
        public BeamAccountsPermissionsConfig $permissions,
        #[Title('Demo'), Description('Demo account behavior, signed login links and the credentials used by the demo seeder.'), ConfigKey]
        public BeamAccountsDemoConfig $demo,
        #[Title('Impersonation'), Description('Operator impersonation (particle-identity-resources ticket 03) — the audited "act as this customer" power, distinct from the demo login-as above.'), ConfigKey]
        public BeamAccountsImpersonationConfig $impersonation,
        #[Title('API'), Description('The "proprietary API layer" seam — a satellite\'s second door, for exposing its own token-authenticated API to its own end-users/mobile clients. Prepared but NOT provisioned: default-off, wired to no consumer, no endpoints.'), ConfigKey]
        public BeamAccountsApiConfig $api,
        #[Title('Keys'), Description('The per-host KEY-MANAGEMENT seam. beam operates separately from splicewire, so a beam site manages keys only for ITSELF — each site owns its own keys, there is no central token store and no cross-host reach.'), ConfigKey]
        public BeamAccountsKeysConfig $keys,
        #[Title('OIDC'), Description('The per-host OIDC-ISSUER seam (tenant-database-upsell ticket 16): tower proves its own identity to any OIDC-federation-capable consumer (GCP Workload Identity Federation, most immediately) via a self-hosted JWKS + short-lived self-signed JWTs, never a static secret.'), ConfigKey]
        public BeamAccountsOidcConfig $oidc,
        #[Title('Entitlements'), Description('Declarative named ENTITLEMENT BUNDLES (Frame OS ticket 09, ADR-0013 §3/§5). A bundle is a named Set<entitlementKey> — the reusable product-facing unit a plan maps to.'), ConfigKey]
        public BeamAccountsEntitlementsConfig $entitlements,
        #[Title('Teams'), Description('The team-admin resources (Members / Invitations) scope to the acting request\'s team. The domain-neutral default is the current user\'s current-or-personal team; a host whose active team is a different concept, such as a per-request tenant, supplies teams.resolver.'), ConfigKey]
        public BeamAccountsTeamsConfig $teams,
        #[Title('Roles'), Description('What each team role may DO to a cascade-policed model — the permission rows `Authorization\RolePermissions` writes and attaches whenever a team-scoped spatie role is created ({@see \Splicewire\Beam\Accounts\Teams\TeamProvisioner::syncSpatieRole()}).'), ConfigKey]
        public BeamAccountsRolesConfig $roles,
        #[Title('Tokens'), Description('The API-tokens resource. `model` is the PAT model the list/revoke reads (a host with a bespoke PAT — its own connection, a uuid key — binds its class; null = the package\'s own model).'), ConfigKey]
        public BeamAccountsTokensConfig $tokens,
        #[Title('Invitations'), Description('The invitations resource. `connection` is the seam that lets the one packaged `Invitation` serve a TENANTED host as well as a single-database one, and it is why `splicewire/laravel-beam-tenancy` no longer forks a `TenantInvitation`/`tenant_invitations` pair of its own.'), ConfigKey]
        public BeamAccountsInvitationsConfig $invitations,
        #[Title('Users'), Description('The users resource — the identity roster. `scope` is the load-bearing row-level isolation on the widest shared table in the package: an `(Builder, ?Authenticatable): Builder` callable applied to BOTH the list and the per-record read, so the two can never disagree.'), ConfigKey]
        public BeamAccountsUsersConfig $users,
        #[Title('Operator shell'), Description('The package\'s `/operator` home (`operator.home`): the user, team and pending-invitation counts, and links to the operator pages this host mounts. `enabled` false leaves `/operator` entirely to the host (so does a host route already named `operator.home`).'), ConfigKey]
        public BeamAccountsOperatorShellConfig $operator_shell,
    ) {
    }
}
