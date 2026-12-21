<?php

namespace App\Http\Requests\Admin;

use App\Admin\Authorization\AdministratorPermission;
use App\Models\Administrator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Authorizes and validates the manual refusal of one invite reward.
 */
final class RejectInviteRewardRequest extends FormRequest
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
     * Requires a written explanation for the audit record.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'note' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }
}
