<?php

namespace App\Http\Requests\Admin;

use App\Admin\Authorization\AdministratorPermission;
use App\Content\PublicationTime;
use App\Models\Administrator;
use App\Polls\PollRequirementType;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Authorizes and validates one poll with up to six bilingual answers.
 */
final class SavePollRequest extends FormRequest
{
    public const MAXIMUM_OPTIONS = 6;

    /**
     * Allows only administrators who manage content.
     */
    public function authorize(): bool
    {
        $administrator = $this->user('admin');

        return $administrator instanceof Administrator
            && $administrator->hasPermission(AdministratorPermission::ManageContent);
    }

    /**
     * Returns the question, answer, time window and requirement rules.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'question_en' => ['required', 'string', 'max:255'],
            'question_bg' => ['nullable', 'string', 'max:255'],
            'options' => ['required', 'array', 'max:'.self::MAXIMUM_OPTIONS],
            'options.*.label_en' => ['nullable', 'string', 'max:160'],
            'options.*.label_bg' => ['nullable', 'string', 'max:160'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'ends_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:starts_at'],
            'requirement_type' => ['required', Rule::enum(PollRequirementType::class)],
            'requirement_value' => ['required', 'integer', 'between:0,1000000'],
        ];
    }

    /**
     * Requires at least two answers and an English label for every Bulgarian one.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                foreach ((array) $this->input('options', []) as $index => $option) {
                    $englishLabel = trim((string) ($option['label_en'] ?? ''));
                    $bulgarianLabel = trim((string) ($option['label_bg'] ?? ''));

                    if ($englishLabel === '' && $bulgarianLabel !== '') {
                        $validator->errors()->add('options.'.$index.'.label_en', __('ui.admin.poll_option_english_required'));
                    }
                }

                if (count($this->pollOptions()) < 2) {
                    $validator->errors()->add('options', __('ui.admin.poll_options_minimum'));
                }
            },
        ];
    }

    /**
     * Returns the poll columns with the times converted from the server timezone to UTC.
     *
     * @return array{question_en: string, question_bg: string|null, starts_at: CarbonImmutable, ends_at: CarbonImmutable, requirement_type: string, requirement_value: int}
     */
    public function pollAttributes(): array
    {
        $publicationTime = app(PublicationTime::class);
        $bulgarianQuestion = trim($this->string('question_bg')->toString());

        return [
            'question_en' => trim($this->string('question_en')->toString()),
            'question_bg' => $bulgarianQuestion === '' ? null : $bulgarianQuestion,
            'starts_at' => $publicationTime->fromAdministratorInput($this->string('starts_at')->toString()),
            'ends_at' => $publicationTime->fromAdministratorInput($this->string('ends_at')->toString()),
            'requirement_type' => $this->string('requirement_type')->toString(),
            'requirement_value' => $this->integer('requirement_value'),
        ];
    }

    /**
     * Returns the filled answers in form order; empty rows are skipped.
     *
     * @return list<array{label_en: string, label_bg: string|null}>
     */
    public function pollOptions(): array
    {
        $options = [];

        foreach ((array) $this->input('options', []) as $option) {
            $englishLabel = trim((string) ($option['label_en'] ?? ''));
            $bulgarianLabel = trim((string) ($option['label_bg'] ?? ''));

            if ($englishLabel === '') {
                continue;
            }

            $options[] = [
                'label_en' => $englishLabel,
                'label_bg' => $bulgarianLabel === '' ? null : $bulgarianLabel,
            ];
        }

        return $options;
    }
}
