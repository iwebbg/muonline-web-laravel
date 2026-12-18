<?php

namespace App\Http\Requests\Admin;

use App\Admin\Authorization\AdministratorPermission;
use App\Content\PublicationTime;
use App\Models\Administrator;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Authorizes and validates sending a campaign now or at a later time.
 */
final class QueueMarketingCampaignRequest extends FormRequest
{
    /**
     * Allows administrators who manage website content.
     */
    public function authorize(): bool
    {
        $administrator = $this->user('admin');

        return $administrator instanceof Administrator
            && $administrator->hasPermission(AdministratorPermission::ManageContent);
    }

    /**
     * Requires a time in the server timezone only when sending later.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'send_mode' => ['required', 'in:now,scheduled'],
            'scheduled_at' => ['exclude_unless:send_mode,scheduled', 'required', 'date_format:Y-m-d\TH:i'],
        ];
    }

    /**
     * Returns the UTC start time, or null to start immediately.
     */
    public function scheduledAt(): ?CarbonImmutable
    {
        if ($this->validated('send_mode') !== 'scheduled') {
            return null;
        }

        return app(PublicationTime::class)->fromAdministratorInput(
            (string) $this->validated('scheduled_at'),
        );
    }
}
