<?php

namespace App\Http\Requests\Admin;

use App\Admin\Authorization\AdministratorPermission;
use App\Models\Administrator;
use App\Referrals\ReferralSettings;
use App\Referrals\WelcomeBonusTrigger;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the administrator policy for the welcome bonus, invites and contest.
 */
final class UpdateInviteSettingRequest extends FormRequest
{
    private const MAXIMUM_CREDITS = 1_000_000;

    /**
     * Allows only administrators who manage the economy.
     */
    public function authorize(): bool
    {
        $administrator = $this->user('admin');

        return $administrator instanceof Administrator
            && $administrator->hasPermission(AdministratorPermission::ManageEconomy);
    }

    /**
     * Splits the multi-line fields into lists before they are validated.
     */
    protected function prepareForValidation(): void
    {
        $domains = [];

        foreach ($this->lines('blockedEmailDomains') as $domain) {
            $domains[] = ltrim(strtolower($domain), '@');
        }

        $this->merge([
            'blockedEmailDomains' => array_values(array_unique($domains)),
            'contestPrizesEn' => $this->lines('contestPrizesEn'),
            'contestPrizesBg' => $this->lines('contestPrizesBg'),
        ]);
    }

    /**
     * Returns bounded values and requires every prize in both languages.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $prizeCount = count((array) $this->input('contestPrizesEn', []));

        return [
            'welcomeEnabled' => ['required', 'boolean'],
            'welcomeCredits' => ['required', 'integer', 'min:1', 'max:'.self::MAXIMUM_CREDITS],
            'welcomeTrigger' => ['required', Rule::enum(WelcomeBonusTrigger::class)],
            'welcomeLevel' => ['required', 'integer', 'min:1', 'max:1000'],
            'welcomeMaximumPerAddress' => ['required', 'integer', 'min:1', 'max:1000'],
            'blockedEmailDomains' => ['present', 'array', 'max:2000'],
            'blockedEmailDomains.*' => ['string', 'max:253', 'regex:/\A[a-z0-9-]+(\.[a-z0-9-]+)+\z/'],
            'referralEnabled' => ['required', 'boolean'],
            'cookieDays' => ['required', 'integer', 'min:1', 'max:365'],
            'requiredResets' => ['required', 'integer', 'min:0', 'max:10000'],
            'requiredLevel' => ['required', 'integer', 'min:0', 'max:1000'],
            'minimumAccountAgeDays' => ['required', 'integer', 'min:0', 'max:365'],
            'referrerCredits' => ['required', 'integer', 'min:0', 'max:'.self::MAXIMUM_CREDITS],
            'invitedCredits' => ['required', 'integer', 'min:0', 'max:'.self::MAXIMUM_CREDITS],
            'rejectSameAddress' => ['required', 'boolean'],
            'maximumPaidInvites' => ['required', 'integer', 'min:1', 'max:100000'],
            'dailyPaidInvites' => ['required', 'integer', 'min:1', 'max:100000'],
            'contestEnabled' => ['required', 'boolean'],
            'contestStartsOn' => ['nullable', 'date_format:Y-m-d'],
            'contestEndsOn' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:contestStartsOn'],
            'contestPrizesEn' => ['present', 'array', 'max:20'],
            'contestPrizesEn.*' => ['string', 'max:160'],
            'contestPrizesBg' => ['present', 'array', 'size:'.$prizeCount],
            'contestPrizesBg.*' => ['string', 'max:160'],
        ];
    }

    /**
     * Explains the paired prize lists and invalid domains in the administrator's language.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'contestPrizesBg.size' => __('ui.invites.admin.prizes_mismatch'),
            'blockedEmailDomains.*.regex' => __('ui.invites.admin.invalid_domain'),
        ];
    }

    /**
     * Converts the validated form to the typed policy.
     */
    public function settings(): ReferralSettings
    {
        $prizes = [];
        $bulgarianPrizes = $this->validated('contestPrizesBg');

        foreach ($this->validated('contestPrizesEn') as $index => $englishPrize) {
            $prizes[] = [
                'en' => $englishPrize,
                'bg' => $bulgarianPrizes[$index],
            ];
        }

        return new ReferralSettings(
            welcomeEnabled: $this->boolean('welcomeEnabled'),
            welcomeCredits: $this->integer('welcomeCredits'),
            welcomeTrigger: WelcomeBonusTrigger::from($this->validated('welcomeTrigger')),
            welcomeLevel: $this->integer('welcomeLevel'),
            welcomeMaximumPerAddress: $this->integer('welcomeMaximumPerAddress'),
            blockedEmailDomains: $this->validated('blockedEmailDomains'),
            referralEnabled: $this->boolean('referralEnabled'),
            cookieDays: $this->integer('cookieDays'),
            requiredResets: $this->integer('requiredResets'),
            requiredLevel: $this->integer('requiredLevel'),
            minimumAccountAgeDays: $this->integer('minimumAccountAgeDays'),
            referrerCredits: $this->integer('referrerCredits'),
            invitedCredits: $this->integer('invitedCredits'),
            rejectSameAddress: $this->boolean('rejectSameAddress'),
            maximumPaidInvites: $this->integer('maximumPaidInvites'),
            dailyPaidInvites: $this->integer('dailyPaidInvites'),
            contestEnabled: $this->boolean('contestEnabled'),
            contestStartsOn: $this->validated('contestStartsOn'),
            contestEndsOn: $this->validated('contestEndsOn'),
            contestPrizes: $prizes,
        );
    }

    /**
     * Returns the non-empty trimmed lines of one text area.
     *
     * @return list<string>
     */
    private function lines(string $field): array
    {
        $text = $this->input($field);

        if (! is_string($text)) {
            return [];
        }

        $lines = preg_split('/\R/u', $text) ?: [];
        $filledLines = array_filter(array_map(trim(...), $lines), fn (string $line): bool => $line !== '');

        return array_values($filledLines);
    }
}
