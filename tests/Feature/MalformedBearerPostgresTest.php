<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Splicewire\Beam\Accounts\Authorization\TokenAbilitiesScopeResolver;
use Splicewire\Beam\Accounts\Tests\Fixtures\UuidPersonalAccessToken;

class Cs19PostgresToken extends UuidPersonalAccessToken
{
    protected $connection = 'cs19_pgsql';
}

beforeEach(function () {
    $database = getenv('BEAM_ACCOUNTS_TEST_DATABASE');
    if (! $database) {
        $this->markTestSkipped('Run through test-full --pgsql with its beam-dev database carrier.');
    }
    expect($database)->toStartWith('test_');
    config(['database.connections.cs19_pgsql' => [
        'driver' => 'pgsql',
        'host' => getenv('BEAM_ACCOUNTS_TEST_HOST'),
        'port' => getenv('BEAM_ACCOUNTS_TEST_PORT'),
        'database' => $database,
        'username' => getenv('BEAM_ACCOUNTS_TEST_USERNAME'),
        'password' => getenv('BEAM_ACCOUNTS_TEST_PASSWORD') ?: '',
        'charset' => 'utf8', 'prefix' => '', 'schema' => 'public',
    ]]);
    expect(DB::connection('cs19_pgsql')->getDriverName())->toBe('pgsql');
    expect(DB::connection('cs19_pgsql')->selectOne('select current_database() as name')->name)->toBe($database);
    Schema::connection('cs19_pgsql')->create('personal_access_tokens', function (Blueprint $table) {
        $table->uuid('id')->primary();
        $table->string('token', 64)->unique();
        $table->text('abilities')->nullable();
        $table->timestamp('expires_at')->nullable();
        $table->timestamps();
    });
    $this->cs19PreviousModel = Sanctum::personalAccessTokenModel();
    Sanctum::usePersonalAccessTokenModel(Cs19PostgresToken::class);
    Route::get('/cs19/resolver', fn () => response()->json([
        'scope' => (new TokenAbilitiesScopeResolver)->resolve(),
    ]));
});

afterEach(function () {
    if (isset($this->cs19PreviousModel)) {
        Sanctum::usePersonalAccessTokenModel($this->cs19PreviousModel);
        Schema::connection('cs19_pgsql')->dropIfExists('personal_access_tokens');
        DB::purge('cs19_pgsql');
    }
});

it('answers a malformed UUID bearer with coded 401 on PostgreSQL', function () {
    $this->withToken('1|x')->getJson('/cs19/resolver')
        ->assertStatus(401)->assertJsonPath('code', 'unauthorized');
});

it('never submits a malformed UUID bearer id to PostgreSQL', function () {
    $attempts = [];
    DB::connection('cs19_pgsql')->beforeExecuting(function ($query, $bindings) use (&$attempts) {
        $attempts[] = [$query, $bindings];
    });
    $this->withToken('1|x')->getJson('/cs19/resolver');
    expect($attempts)->toBe([]);
});

it('resolves a valid UUID scoped token and keeps legacy opaque lookup', function () {
    $id = '019b0000-0000-7000-8000-000000000019';
    DB::connection('cs19_pgsql')->table('personal_access_tokens')->insert([
        'id' => $id, 'token' => hash('sha256', 'secret'),
        'abilities' => json_encode(['entity.view']), 'created_at' => now(), 'updated_at' => now(),
    ]);
    $this->withToken($id.'|secret')->getJson('/cs19/resolver')
        ->assertOk()->assertJsonPath('scope', ['entity.view']);
    $this->withToken('secret')->getJson('/cs19/resolver')
        ->assertOk()->assertJsonPath('scope', ['entity.view']);
    $this->withToken('019b0000-0000-7000-8000-000000000020|missing')->getJson('/cs19/resolver')
        ->assertOk()->assertJsonPath('scope', null);
});
