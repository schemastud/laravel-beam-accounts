<?php

use Splicewire\Beam\Accounts\Data\CreateInvitationData;
use Splicewire\Beam\Accounts\Data\ProfileUpdateInputData;
use Splicewire\Beam\Write\Contracts\MapsToModelAttributes;
use Splicewire\Beam\Write\ModelAttributeMapper;

// particle-write-surface 10: the `invitations` and `users` resources' `input:` classes declare their column maps,
// so neither reaches the snake-case fallback.

it('maps an invitation to its two columns', function () {
    $input = new CreateInvitationData(email: 'ada@example.test', role: 'admin');

    expect($input)->toBeInstanceOf(MapsToModelAttributes::class)
        ->and(ModelAttributeMapper::map($input))->toBe(['email' => 'ada@example.test', 'role' => 'admin']);
});

it('leaves preferred_locale alone when the profile body omits it', function () {
    $input = ProfileUpdateInputData::from(['name' => 'Ada', 'email' => 'ada@example.test']);

    expect($input)->toBeInstanceOf(MapsToModelAttributes::class)
        ->and(ModelAttributeMapper::map($input))->toBe(['name' => 'Ada', 'email' => 'ada@example.test']);
});

it('writes preferred_locale when the profile body sends it, including an explicit null', function (?string $locale) {
    $input = ProfileUpdateInputData::from(['name' => 'Ada', 'email' => 'ada@example.test', 'preferredLocale' => $locale]);

    expect(ModelAttributeMapper::map($input))
        ->toBe(['name' => 'Ada', 'email' => 'ada@example.test', 'preferred_locale' => $locale]);
})->with([
    'a locale' => ['fr'],
    'automatic (null)' => [null],
]);
