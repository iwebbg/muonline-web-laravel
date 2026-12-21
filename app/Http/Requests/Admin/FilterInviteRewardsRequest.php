<?php

namespace App\Http\Requests\Admin;

use App\Admin\Authorization\AdministratorPermission;
use App\Models\Administrator;
use App\Referrals\InviteRejectionReason;
use App\Referrals\InviteRewardStatus;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Authorizes and normalizes the administrator filters for invites and welcome bonuses.
 */
final class FilterInviteRewardsRequest extends FormRequest
{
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
     * Returns bounded filters for one of the two reward lists.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'list' => ['nullable', Rule::in(['invites', 'bonuses'])],
            'search' => ['nullable', 'string', 'max:10', 'regex:/\A[A-Za-z0-9_-]+\z/'],
            'status' => ['nullable', Rule::enum(InviteRewardStatus::class)],
            'reason' => ['nullable', Rule::enum(InviteRejectionReason::class)],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ];
    }

    /**
     * Reports whether the welcome bonus list was selected instead of the invites.
     */
    public function showsWelcomeBonuses(): bool
    {
        return $this->string('list')->toString() === 'bonuses';
    }

    /**
     * Returns the account name fragment.
     */
    public function search(): string
    {
        return $this->string('search')->trim()->toString();
    }

    /**
     * Returns the selected state or null for all.
     */
    public function status(): ?InviteRewardStatus
    {
        return InviteRewardStatus::tryFrom($this->string('status')->toString());
    }

    /**
     * Returns the selected refusal reason or null for all.
     */
    public function reason(): ?InviteRejectionReason
    {
        return InviteRejectionReason::tryFrom($this->string('reason')->toString());
    }

    /**
     * Returns the inclusive lower boundary of the registration date.
     */
    public function dateFrom(): ?CarbonImmutable
    {
        return $this->day('date_from');
    }

    /**
     * Returns the exclusive start of the day after the selected upper boundary.
     */
    public function dateTo(): ?CarbonImmutable
    {
        return $this->day('date_to')?->addDay();
    }

    /**
     * Reads one optional calendar day in the server timezone and converts it to storage time.
     */
    private function day(string $field): ?CarbonImmutable
    {
        $date = $this->string($field)->toString();

        if ($date === '') {
            return null;
        }

        return CarbonImmutable::parse($date, (string) config('game.event_timezone'))
            ->startOfDay()
            ->utc();
    }
}
