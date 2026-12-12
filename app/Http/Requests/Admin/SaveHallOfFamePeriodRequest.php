<?php

namespace App\Http\Requests\Admin;

use App\Game\Contracts\CharacterEditRepository;
use App\Models\Administrator;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates one Hall of Fame period: its date range and ordered hero names.
 */
final class SaveHallOfFamePeriodRequest extends FormRequest
{
    public const int MAXIMUM_HEROES = 50;

    /** @var list<string> */
    private array $canonicalHeroNames = [];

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
            'heroes' => ['required', 'array', 'min:1', 'max:'.self::MAXIMUM_HEROES],
            'heroes.*' => ['required', 'string', 'min:3', 'max:10', 'regex:/\A[A-Za-z0-9_-]+\z/'],
        ];
    }

    /**
     * Rejects repeated names and names that are not real characters in the game database.
     *
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function ($validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $repository = app(CharacterEditRepository::class);
                $canonicalNames = [];

                foreach ($this->input('heroes', []) as $submittedName) {
                    $snapshot = $repository->find(trim((string) $submittedName));

                    if ($snapshot === null) {
                        $validator->errors()->add('heroes', __('ui.admin.hall_of_fame_heroes_unknown', ['name' => $submittedName]));

                        return;
                    }

                    $canonicalNames[] = $snapshot->characterName;
                }

                $lowercaseNames = array_map('strtolower', $canonicalNames);

                if (count(array_unique($lowercaseNames)) !== count($lowercaseNames)) {
                    $validator->errors()->add('heroes', __('ui.admin.hall_of_fame_heroes_duplicate'));

                    return;
                }

                $this->canonicalHeroNames = $canonicalNames;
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
     * Returns the verified character names, spelled as stored in the game, in placement order.
     *
     * @return list<string>
     */
    public function heroNames(): array
    {
        return $this->canonicalHeroNames;
    }
}
