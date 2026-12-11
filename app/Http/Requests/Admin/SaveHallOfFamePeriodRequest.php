<?php

namespace App\Http\Requests\Admin;

use App\Models\Administrator;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates one Hall of Fame period: its date range and ordered hero names.
 */
final class SaveHallOfFamePeriodRequest extends FormRequest
{
    public const int MAXIMUM_HEROES = 50;

    /**
     * Allows only authenticated application administrator identities.
     */
    public function authorize(): bool
    {
        return $this->user('admin') instanceof Administrator;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'dateFrom' => ['required', 'date_format:Y-m-d'],
            'dateTo' => ['required', 'date_format:Y-m-d', 'after_or_equal:dateFrom'],
            'heroes' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * Rejects hero lists that are empty, too long, malformed or contain a repeated name.
     *
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function ($validator): void {
                if ($validator->errors()->has('heroes')) {
                    return;
                }

                $names = $this->heroNames();

                if ($names === [] || count($names) > self::MAXIMUM_HEROES) {
                    $validator->errors()->add('heroes', __('ui.admin.hall_of_fame_heroes_count', ['max' => self::MAXIMUM_HEROES]));

                    return;
                }

                foreach ($names as $name) {
                    if (preg_match('/\A[A-Za-z0-9_-]{3,10}\z/', $name) !== 1) {
                        $validator->errors()->add('heroes', __('ui.admin.hall_of_fame_heroes_invalid', ['name' => $name]));

                        return;
                    }
                }

                $lowercaseNames = array_map('strtolower', $names);

                if (count(array_unique($lowercaseNames)) !== count($lowercaseNames)) {
                    $validator->errors()->add('heroes', __('ui.admin.hall_of_fame_heroes_duplicate'));
                }
            },
        ];
    }

    /**
     * Returns the validated range start.
     */
    public function dateFrom(): string
    {
        return (string) $this->validated('dateFrom');
    }

    /**
     * Returns the validated range end.
     */
    public function dateTo(): string
    {
        return (string) $this->validated('dateTo');
    }

    /**
     * Splits the submitted text into trimmed hero names, one per line, in placement order.
     *
     * @return list<string>
     */
    public function heroNames(): array
    {
        $lines = preg_split('/\R/', (string) $this->input('heroes', '')) ?: [];
        $names = [];

        foreach ($lines as $line) {
            $name = trim($line);

            if ($name !== '') {
                $names[] = $name;
            }
        }

        return $names;
    }
}
