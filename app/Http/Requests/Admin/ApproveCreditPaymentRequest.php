<?php

namespace App\Http\Requests\Admin;

use App\Admin\Authorization\AdministratorPermission;
use App\Models\Administrator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Requires an economy administrator, the provider's payment reference and an explicit check.
 */
final class ApproveCreditPaymentRequest extends FormRequest
{
    /**
     * Allows only administrators who can manage the Credits economy.
     */
    public function authorize(): bool
    {
        $administrator = $this->user('admin');

        return $administrator instanceof Administrator
            && $administrator->hasPermission(AdministratorPermission::ManageEconomy);
    }

    /**
     * Requires the provider's transaction reference and confirmation that the payment was verified.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reference' => ['required', 'string', 'max:128', 'regex:/\A[a-zA-Z0-9_.:-]+\z/'],
            'verified' => ['required', 'accepted'],
        ];
    }
}
