<?php

use App\Models\User;
use Illuminate\Support\Facades\Log;

function credentials(string $password = 'secret123', string $email = 'ada@example.com'): array
{
    return ['email' => $email, 'password' => $password];
}

it('returns a token on successful login', function () {
    User::factory()->create(['email' => 'ada@example.com', 'password' => bcrypt('secret123')]);

    $this->postJson('/api/login', credentials())
        ->assertOk()
        ->assertJsonStructure(['success', 'data' => ['token']]);
});

it('returns 401 on wrong password', function () {
    User::factory()->create(['email' => 'ada@example.com', 'password' => bcrypt('secret123')]);

    $this->postJson('/api/login', credentials('wrong'))
        ->assertUnauthorized()
        ->assertJson(['success' => false]);
});

it('returns 422 when password is missing', function () {
    $this->postJson('/api/login', ['email' => 'ada@example.com'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password');
});

it('returns 422 when email is missing or invalid', function (array $payload) {
    $this->postJson('/api/login', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
})->with([
    'missing' => [['password' => 'secret123']],
    'invalid' => [['email' => 'not-an-email', 'password' => 'secret123']],
]);

it('returns 422 when password exceeds the maximum length', function () {
    $this->postJson('/api/login', credentials(str_repeat('a', 256)))
        ->assertUnprocessable();
});

it('logs in the user owning the email, not the first user', function () {
    User::factory()->create(['email' => 'first@example.com', 'password' => bcrypt('first-pass')]);
    $second = User::factory()->create(['email' => 'second@example.com', 'password' => bcrypt('second-pass')]);

    $this->postJson('/api/login', credentials('first-pass', 'second@example.com'))
        ->assertUnauthorized();

    $this->postJson('/api/login', credentials('second-pass', 'second@example.com'))
        ->assertOk();
    expect($second->tokens()->count())->toBe(1);
});

it('matches the email case-insensitively', function () {
    User::factory()->create(['email' => 'ada@example.com', 'password' => bcrypt('secret123')]);

    $this->postJson('/api/login', credentials('secret123', 'Ada@Example.COM'))
        ->assertOk();
});

it('answers an unknown email exactly like a wrong password', function () {
    User::factory()->create(['email' => 'ada@example.com', 'password' => bcrypt('secret123')]);

    $unknown = $this->postJson('/api/login', credentials('secret123', 'nobody@example.com'));
    $wrong = $this->postJson('/api/login', credentials('wrong'));

    $unknown->assertUnauthorized();
    expect($unknown->json())->toBe($wrong->json());
});

it('revokes token on logout', function () {
    $user = User::factory()->create();
    $token = $user->createToken('web')->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/logout')
        ->assertNoContent();

    // Token record must be deleted from the database
    expect($user->tokens()->count())->toBe(0);
});

it('returns 401 on logout without token', function () {
    $this->postJson('/api/logout')
        ->assertUnauthorized();
});

it('throttles login after too many attempts', function () {
    User::factory()->create(['email' => 'ada@example.com', 'password' => bcrypt('secret123')]);

    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/login', credentials('wrong'));
    }

    $this->postJson('/api/login', credentials('wrong'))
        ->assertStatus(429);
});

it('rejects a token older than the configured expiration', function () {
    $user = User::factory()->create();
    $token = $user->createToken('web')->plainTextToken;

    $this->travel(31)->days();

    $this->withToken($token)
        ->getJson('/api/stats')
        ->assertUnauthorized();

    $this->travelBack();
});

it('does not reflect an unexpected origin in CORS headers', function () {
    $response = $this->getJson('/api/stats', ['Origin' => 'https://evil.example.com']);

    expect($response->headers->get('Access-Control-Allow-Origin'))->not->toBe('*');
});

it('logs a warning on failed login attempts', function () {
    Log::spy();

    User::factory()->create(['email' => 'ada@example.com', 'password' => bcrypt('secret123')]);

    $this->postJson('/api/login', credentials('wrong'));

    Log::shouldHaveReceived('warning')->once();
});
