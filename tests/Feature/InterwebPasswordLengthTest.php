<?php

namespace Tests\Feature;

use App\Http\Requests\Account\UpdateAccountCredentialsRequest;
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
     * Validates one request class with a ten- and an eleven-character password.
     *
     * @param  class-string<FormRequest>  $requestClass
     */
    private function assertLimitIsEnforced(string $requestClass, string $field): void
    {
        $rules = (new $requestClass)->rules()[$field];

        $this->assertTrue(
            Validator::make([$field => 'abcdefghij', $field.'_confirmation' => 'abcdefghij'], [$field => $rules])->passes(),
            $requestClass.' must accept a 10-character password.',
        );
        $this->assertTrue(
            Validator::make([$field => 'abcdefghijk', $field.'_confirmation' => 'abcdefghijk'], [$field => $rules])->fails(),
            $requestClass.' must reject an 11-character password.',
        );
    }
}
