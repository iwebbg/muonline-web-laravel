@php
    $pollOptions = $poll?->options ?? collect();
    $optionsLocked = $poll !== null && $poll->votes_count > 0;
@endphp
<div class="grid gap-5 md:grid-cols-2">
    <label class="field-group">
        <span>{{ __('ui.admin.poll_question_en') }}</span>
        <input type="text" name="question_en" value="{{ old('question_en', $poll?->question_en) }}" maxlength="255" required>
    </label>
    <label class="field-group">
        <span>{{ __('ui.admin.poll_question_bg') }}</span>
        <input type="text" name="question_bg" value="{{ old('question_bg', $poll?->question_bg) }}" maxlength="255">
    </label>
</div>

<fieldset class="grid gap-3">
    <legend class="text-sm font-semibold text-white">{{ __('ui.admin.poll_options') }}</legend>
    <p class="text-xs text-steel">{{ $optionsLocked ? __('ui.admin.poll_options_locked_help') : __('ui.admin.poll_options_help') }}</p>
    @for ($optionIndex = 0; $optionIndex < \App\Http\Requests\Admin\SavePollRequest::MAXIMUM_OPTIONS; $optionIndex++)
        @php($pollOption = $pollOptions->values()->get($optionIndex))
        @if (! $optionsLocked || $pollOption !== null)
            <div class="grid gap-3 md:grid-cols-2">
                <label class="field-group">
                    <span>{{ __('ui.admin.poll_option_en', ['number' => $optionIndex + 1]) }}</span>
                    <input type="text" name="options[{{ $optionIndex }}][label_en]" value="{{ old('options.'.$optionIndex.'.label_en', $pollOption?->label_en) }}" maxlength="160" @required($optionsLocked || $optionIndex < 2)>
                </label>
                <label class="field-group">
                    <span>{{ __('ui.admin.poll_option_bg', ['number' => $optionIndex + 1]) }}</span>
                    <input type="text" name="options[{{ $optionIndex }}][label_bg]" value="{{ old('options.'.$optionIndex.'.label_bg', $pollOption?->label_bg) }}" maxlength="160">
                </label>
            </div>
        @endif
    @endfor
</fieldset>

<div class="grid gap-5 md:grid-cols-2">
    <label class="field-group">
        <span>{{ __('ui.admin.poll_starts_at') }}</span>
        <input type="datetime-local" name="starts_at" value="{{ old('starts_at', $poll !== null ? $publicationTime->forAdministratorInput($poll->starts_at) : '') }}" required>
    </label>
    <label class="field-group">
        <span>{{ __('ui.admin.poll_ends_at') }}</span>
        <input type="datetime-local" name="ends_at" value="{{ old('ends_at', $poll !== null ? $publicationTime->forAdministratorInput($poll->ends_at) : '') }}" required>
    </label>
</div>
<p class="text-xs text-steel">{{ __('ui.admin.poll_time_help', ['timezone' => config('game.content_timezone')]) }}</p>

<div class="grid gap-5 md:grid-cols-2">
    <label class="field-group">
        <span>{{ __('ui.admin.poll_requirement_type') }}</span>
        <select name="requirement_type" required>
            @foreach (\App\Polls\PollRequirementType::cases() as $requirementType)
                <option value="{{ $requirementType->value }}" @selected(old('requirement_type', $poll?->requirement_type->value ?? 'level') === $requirementType->value)>{{ __('ui.admin.poll_requirement_types.'.$requirementType->value) }}</option>
            @endforeach
        </select>
    </label>
    <label class="field-group">
        <span>{{ __('ui.admin.poll_requirement_value') }}</span>
        <input type="number" name="requirement_value" value="{{ old('requirement_value', $poll?->requirement_value ?? 1) }}" min="0" max="1000000" required>
    </label>
</div>
<p class="text-xs text-steel">{{ __('ui.admin.poll_requirement_help') }}</p>
