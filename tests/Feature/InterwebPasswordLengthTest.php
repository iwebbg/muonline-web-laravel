<?php

namespace Tests\Feature;

use App\Game\Versions\Contracts\GameVersionProfile;
use App\Game\Versions\InterwebSeason6\InterwebSeason6Profile;
use App\Http\Requests\Account\UpdateAccountCredentialsRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterAccountRequest;
use App\Http\Requests\Auth\ResetGameAccountPasswordRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * Proves the game client's 10-character password limit holds on every path that sets a password.
 *
 * The Interweb server stores bcrypt hashes, but its login packet still carries at most ten
 * characters, so a longer password could be set on the website and never be typed in the game.
 */
final class InterwebPasswordLengthTest extends TestCase
{
    /**
     * Confirms registration, password change and password recovery all refuse 11 characters and accept 10.
     */
    public function test_every_password_entry_point_enforces_the_ten_character_limit(): void
    {
        $this->assertLimitIsEnforced(RegisterAccountRequest::class, 'password');
        $this->assertLimitIsEnforced(UpdateAccountCredentialsRequest::class, 'password');
        $this->assertLimitIsEnforced(ResetGameAccountPasswordRequest::class, 'password');
    }

    /**
     * Confirms the Season 6 server's longer client field allows 20 characters everywhere, and not 21.
     */
    public function test_season_6_password_entry_points_accept_twenty_characters(): void
    {
        $this->app->instance(GameVersionProfile::class, new InterwebSeason6Profile);

        foreach ([RegisterAccountRequest::class, UpdateAccountCredentialsRequest::class, ResetGameAccountPasswordRequest::class] as $requestClass) {
            $this->assertLimitIsEnforced($requestClass, 'password', maximumLength: 20);
        }

        $signInRules = (new LoginRequest)->rules()['password'];
        $signIn = Validator::make(['password' => str_repeat('a', 20)], ['password' => $signInRules]);

        $this->assertTrue($signIn->passes());
    }

    /**
     * Validates one request class with a password of the longest length and one character more.
     *
     * @param  class-string<FormRequest>  $requestClass
     */
    private function assertLimitIsEnforced(string $requestClass, string $field, int $maximumLength = 10): void
    {
        $rules = (new $requestClass)->rules()[$field];
        $longestPassword = str_repeat('a', $maximumLength);
        $tooLongPassword = $longestPassword.'a';

        $this->assertTrue(
            Validator::make([$field => $longestPassword, $field.'_confirmation' => $longestPassword], [$field => $rules])->passes(),
            $requestClass.' must accept the longest password.',
        );
        $this->assertTrue(
            Validator::make([$field => $tooLongPassword, $field.'_confirmation' => $tooLongPassword], [$field => $rules])->fails(),
            $requestClass.' must reject a longer password.',
        );
    }
}
