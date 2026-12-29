<?php

namespace App\Http\Requests\Admin;

use App\Admin\Authorization\AdministratorPermission;
use App\Models\Administrator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Allows an economy administrator to cancel a pending Credits order.
 */
final class CancelCreditPaymentRequest extends FormRequest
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
     * The cancellation takes no input.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
