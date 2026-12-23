<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class TestTokenExpirationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_creates_token_with_one_week_expiry(): void
    {
        $user = User::query()->create([
            'name' => 'Token User',
            'login' => 'token_user_' . uniqid(),
            'password' => 'password',
            'role' => 'user',
        ]);

        $response = $this->postJson('/api/auth', [
            'login' => $user->login,
            'password' => 'password',
        ]);

        $response->assertOk();
        $this->assertNotEmpty($response->json('token'));

        $token = PersonalAccessToken::query()->firstOrFail();
        $this->assertNotNull($token->expires_at);
        $this->assertTrue(
            $token->expires_at->between(
                now()->addDays(7)->subMinute(),
                now()->addDays(7)->addMinute()
            )
        );
    }

    public function test_token_expiration_is_renewed_on_use(): void
    {
        $user = User::query()->create([
            'name' => 'Token User',
            'login' => 'token_user_' . uniqid(),
            'password' => 'password',
            'role' => 'user',
        ]);

        $created = $user->createToken('api', ['*'], now()->addDay());
        $tokenId = $created->accessToken->id;

        $response = $this->withHeader(
            'Authorization',
            'Bearer ' . $created->plainTextToken
        )->getJson('/api/server-settings');

        $response->assertOk();

        $token = PersonalAccessToken::query()->findOrFail($tokenId);
        $this->assertTrue(
            $token->expires_at->gt(now()->addDays(6)),
            'Срок действия токена должен продлеваться до недели от текущего момента.'
        );
    }

    public function test_expired_token_is_deleted_and_rejected(): void
    {
        $user = User::query()->create([
            'name' => 'Token User',
            'login' => 'token_user_' . uniqid(),
            'password' => 'password',
            'role' => 'user',
        ]);

        $created = $user->createToken('api', ['*'], now()->subMinute());
        $tokenId = $created->accessToken->id;

        $response = $this->withHeader(
            'Authorization',
            'Bearer ' . $created->plainTextToken
        )->getJson('/api/server-settings');

        $response->assertStatus(401);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $tokenId]);
    }

    public function test_expired_tokens_are_cleaned_on_authenticated_request_without_cron(): void
    {
        Cache::store('file')->forget('sanctum_expired_tokens_prune');

        $user = User::query()->create([
            'name' => 'Token User',
            'login' => 'token_user_' . uniqid(),
            'password' => 'password',
            'role' => 'user',
        ]);

        $expired = $user->createToken('expired', ['*'], now()->subMinute());
        $valid = $user->createToken('valid', ['*'], now()->addDays(7));

        $response = $this->withHeader(
            'Authorization',
            'Bearer ' . $valid->plainTextToken
        )->getJson('/api/server-settings');

        $response->assertOk();
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $expired->accessToken->id,
        ]);
        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $valid->accessToken->id,
        ]);
    }

    public function test_admin_cache_cleanup_removes_expired_tokens(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin User',
            'login' => 'admin_user_' . uniqid(),
            'password' => 'password',
            'role' => 'admin',
        ]);
        \Laravel\Sanctum\Sanctum::actingAs($admin);

        $expired = $admin->createToken('expired', ['*'], now()->subMinute());

        $response = $this->getJson('/api/checkImageResource');

        $response->assertOk();
        $response->assertJsonPath('stats.expired_tokens_deleted', 1);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $expired->accessToken->id,
        ]);
    }

    public function test_prune_command_deletes_expired_tokens(): void
    {
        $user = User::query()->create([
            'name' => 'Token User',
            'login' => 'token_user_' . uniqid(),
            'password' => 'password',
            'role' => 'user',
        ]);

        $expired = $user->createToken('expired', ['*'], now()->subMinute());
        $valid = $user->createToken('valid', ['*'], now()->addDays(7));

        $this->artisan('sanctum:prune-expired', ['--hours' => 0])
            ->assertSuccessful();

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $expired->accessToken->id,
        ]);
        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $valid->accessToken->id,
        ]);
    }
}
