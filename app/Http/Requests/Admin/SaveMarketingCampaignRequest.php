<?php

namespace App\Http\Requests\Admin;

use App\Admin\Authorization\AdministratorPermission;
use App\Models\Administrator;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Authorizes and validates the text of one marketing campaign.
 */
final class SaveMarketingCampaignRequest extends FormRequest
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
     * Returns the subject, preview text, Markdown body and email language rules.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:200'],
            'preheader' => ['nullable', 'string', 'max:255'],
            'body_markdown' => ['required', 'string', 'max:20000'],
            'locale' => ['required', 'in:bg,en'],
        ];
    }

    /**
     * Returns the trimmed campaign attributes ready for storage.
     *
     * @return array{subject: string, preheader: ?string, body_markdown: string, locale: string}
     */
    public function campaignAttributes(): array
    {
        $preheader = trim((string) $this->validated('preheader'));

        return [
            'subject' => trim((string) $this->validated('subject')),
            'preheader' => $preheader === '' ? null : $preheader,
            'body_markdown' => trim((string) $this->validated('body_markdown')),
            'locale' => (string) $this->validated('locale'),
        ];
    }
}
