<?php

namespace App\Http\Requests\Account;

use App\Payments\PaymentProvider;
use App\Website\TermsOfSalePage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validates one credit package purchase and the buyer's immediate-delivery consent.
 */
class PurchaseCreditPackageRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * The consent is only asked for while a Terms of Sale page is published;
     * without one the purchase is refused in after() with its own message.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(TermsOfSalePage $termsOfSalePage): array
    {
        return [
            'provider' => ['required', Rule::enum(PaymentProvider::class)],
            'immediate_delivery_consent' => [
                Rule::excludeIf(fn (): bool => $termsOfSalePage->current() === null),
                'accepted',
            ],
        ];
    }

    /**
     * Refuses every purchase while no published Terms of Sale page is selected.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(TermsOfSalePage $termsOfSalePage): array
    {
        return [
            function (Validator $validator) use ($termsOfSalePage): void {
                if ($termsOfSalePage->current() === null) {
                    $validator->errors()->add('terms_of_sale', __('ui.account.credits_terms_unavailable'));
                }
            },
        ];
    }

    /**
     * Returns the custom messages for the purchase form.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'immediate_delivery_consent.accepted' => __('ui.account.credits_consent_required'),
        ];
    }
}
