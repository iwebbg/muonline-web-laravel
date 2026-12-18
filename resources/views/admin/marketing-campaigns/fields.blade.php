{{-- Shared subject, preview text, language and Markdown body inputs of a campaign. --}}
<div class="grid gap-5 md:grid-cols-[minmax(0,1fr)_12rem]">
    <label class="field-group">
        <span>{{ __('ui.admin.marketing_subject') }}</span>
        <input type="text" name="subject" value="{{ old('subject', $campaign?->subject) }}" required maxlength="200">
    </label>
    <label class="field-group">
        <span>{{ __('ui.admin.marketing_locale') }}</span>
        <select name="locale">
            @foreach (['bg' => 'Български', 'en' => 'English'] as $localeCode => $localeName)
                <option value="{{ $localeCode }}" @selected(old('locale', $campaign?->locale ?? app()->getLocale()) === $localeCode)>{{ $localeName }}</option>
            @endforeach
        </select>
    </label>
</div>
<label class="field-group">
    <span>{{ __('ui.admin.marketing_preheader') }}</span>
    <input type="text" name="preheader" value="{{ old('preheader', $campaign?->preheader) }}" maxlength="255">
    <small>{{ __('ui.admin.marketing_preheader_help') }}</small>
</label>
<label class="field-group">
    <span>{{ __('ui.admin.marketing_body') }}</span>
    <textarea name="body_markdown" rows="14" required maxlength="20000" class="font-mono text-sm">{{ old('body_markdown', $campaign?->body_markdown) }}</textarea>
    <small>{{ __('ui.admin.marketing_body_help') }}</small>
</label>
