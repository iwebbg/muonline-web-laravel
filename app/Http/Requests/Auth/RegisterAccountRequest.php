<?php

namespace App\Http\Requests\Auth;

use App\AccountRegistration\PersonalCode;
use App\Game\GamePasswordLength;
use App\Game\Versions\Contracts\GameVersionProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * Validates one guest request against the verified legacy account limits.
 */
final class RegisterAccountRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'username' => [
                'required',
                'string',
                'min:4',
                'max:10',
                'regex:/\A[A-Za-z0-9_-]+\z/',
            ],
            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:50',
            ],
            'password' => [
                'required',
                'string',
                'min:4',
                'max:'.GamePasswordLength::maximum(),
                'regex:/\A[A-Za-z0-9_-]+\z/',
                'confirmed',
            ],
            ...$this->personalCodeRules(),
            'recaptcha_token' => [
                config('services.recaptcha.enabled', false) ? 'required' : 'nullable',
                'string',
                'max:4096',
            ],
        ];
    }

    /**
     * Returns the rule of the personal code, only for a game version whose players choose one.
     *
     * @return array<string, list<string>>
     */
    private function personalCodeRules(): array
    {
        $capabilities = app(GameVersionProfile::class)->capabilities();

        if (! $capabilities->personalCode) {
            return [];
        }

        return [
            'personal_code' => [
                'required',
                'string',
                'regex:'.PersonalCode::PATTERN,
                'different:password',
            ],
        ];
    }

    /**
     * Returns localized messages for the legacy-specific validation boundary.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.required' => __('ui.registration.username_required'),
            'username.min' => __('ui.registration.username_length'),
            'username.max' => __('ui.registration.username_length'),
            'username.regex' => __('ui.registration.legacy_characters'),
            'email.required' => __('ui.registration.email_required'),
            'email.email' => __('ui.registration.email_invalid'),
            'email.max' => __('ui.registration.email_length'),
            'password.required' => __('ui.registration.password_required'),
            'password.min' => __('ui.registration.password_length', ['maximum' => GamePasswordLength::maximum()]),
            'password.max' => __('ui.registration.password_length', ['maximum' => GamePasswordLength::maximum()]),
            'password.regex' => __('ui.registration.legacy_characters'),
            'password.confirmed' => __('ui.registration.password_confirmation'),
            'personal_code.required' => __('ui.registration.personal_code_required'),
            'personal_code.string' => __('ui.registration.personal_code_format'),
            'personal_code.regex' => __('ui.registration.personal_code_format'),
            'personal_code.different' => __('ui.registration.personal_code_same_as_password'),
            'recaptcha_token.required' => __('ui.registration.recaptcha_failed'),
        ];
    }

    /**
     * Normalizes non-secret identity fields before validation.
     */
    protected function prepareForValidation(): void
    {
        $username = trim($this->string('username')->toString());
        $email = Str::lower(trim($this->string('email')->toString()));

        $this->merge([
            'username' => $username,
            'email' => $email,
        ]);
    }

    /**
     * Returns the validated legacy account identifier.
     */
    public function username(): string
    {
        return (string) $this->validated('username');
    }

    /**
     * Returns the validated email address.
     */
    public function email(): string
    {
        return (string) $this->validated('email');
    }

    /**
     * Returns the validated password required by the active game profile.
     */
    public function password(): string
    {
        return (string) $this->validated('password');
    }

    /**
     * Returns the validated personal code, or null when the active game version has none to choose.
     */
    public function personalCode(): ?string
    {
        $personalCode = $this->validated('personal_code');

        return $personalCode === null ? null : (string) $personalCode;
    }

    /**
     * Returns the short-lived reCAPTCHA token supplied for this form submission.
     */
    public function recaptchaToken(): string
    {
        return (string) $this->validated('recaptcha_token', '');
    }
}
