{{-- Vacature-informatie. --}}
@php
    $options = \App\Support\PortalOptions::class;
    $selectedTypes = old('employment_types', $vacancy->employment_types ?? []);
    $selectedSpecialism = (string) old('specialism', $vacancy->specialism);
    $selectedSkills = array_values(array_filter((array) old('skills', $vacancy->skills ?? [])));
    // Suggesties: skills die al op een online vacature staan; nieuwe skills voegt de werkgever zelf toe.
    $skillOptions = \App\Models\Vacancy::query()->published()->whereNotNull('skills')->pluck('skills')
        ->flatten()->filter()->merge($selectedSkills)
        ->unique(fn ($skill) => mb_strtolower($skill))
        ->sort(SORT_NATURAL | SORT_FLAG_CASE)->values();
@endphp

<div class="portal-field">
    <label class="portal-label" for="title">{{ __('Job title') }}</label>
    <input class="portal-input" id="title" name="title" type="text" value="{{ old('title', $vacancy->title) }}" placeholder="{{ __('E.g. Senior Sustainability Consultant') }}" maxlength="255" required>
    <p class="portal-help">{{ __('Keep the title short and to the point, for example "ESG Analyst".') }}</p>
</div>

<div class="portal-field">
    <label class="portal-label" for="location">{{ __('Location') }}</label>
    <input class="portal-input" id="location" name="location" type="text" value="{{ old('location', $vacancy->location) }}" placeholder="{{ __('E.g. Ghent or Remote') }}" maxlength="255" required>
    <p class="portal-help">{{ __('Hybrid, remote or a short explanation is also possible.') }}</p>
</div>

<div class="portal-field">
    <label class="portal-label" for="employment_types">{{ __('Employment type') }}</label>
    <select id="employment_types" class="portal-select-multiselect" name="employment_types[]" multiple data-placeholder="{{ __('Select employment type') }}" data-search-placeholder="{{ __('Search...') }}" data-required-message="{{ __('Choose at least one employment type.') }}">
        @foreach ($options::EMPLOYMENT_TYPES as $option)
            <option value="{{ $option }}" @selected(in_array($option, $selectedTypes, true))>{{ __($option) }}</option>
        @endforeach
    </select>
    <p class="portal-help">{{ __('You can select multiple employment types.') }}</p>
    <p class="portal-field__error" data-error-for="employment_types" hidden>{{ __('Choose at least one employment type.') }}</p>
</div>

<div class="portal-field">
    <label class="portal-label" for="specialism">{{ __('Field') }} <span class="portal-optional">{{ __('(recommended)') }}</span></label>
    <select id="specialism" class="portal-select-multiselect" name="specialism" data-placeholder="{{ __('Select a field') }}" data-search-placeholder="{{ __('Search...') }}">
        <option value="" @selected($selectedSpecialism === '')>{{ __('No field') }}</option>
        @foreach ($options::SPECIALISMS as $option)
            <option value="{{ $option }}" @selected($selectedSpecialism === $option)>{{ __($option) }}</option>
        @endforeach
    </select>
    <p class="portal-help">{{ __('Determines the category the job is listed under and which related jobs are shown.') }}</p>
    @error('specialism')<p class="portal-field__error">{{ $message }}</p>@enderror
</div>

<div class="portal-field">
    <label class="portal-label" for="skills">{{ __('Skills') }} <span class="portal-optional">{{ __('(optional)') }}</span></label>
    <select id="skills" class="portal-select-multiselect" name="skills[]" multiple data-placeholder="{{ __('E.g. CSRD, Life Cycle Assessment or GHG Protocol') }}" data-search-placeholder="{{ __('Search or type a new skill...') }}" data-allow-custom="1" data-empty-label="{{ __('No existing skill found') }}">
        @foreach ($skillOptions as $skill)
            <option value="{{ $skill }}" @selected(in_array($skill, $selectedSkills, true))>{{ $skill }}</option>
        @endforeach
    </select>
    <p class="portal-help">{{ __('Tools and skills that matter for this role. Skill not listed? Type it and choose "Add".') }}</p>
    @error('skills')<p class="portal-field__error">{{ $message }}</p>@enderror
    @error('skills.*')<p class="portal-field__error">{{ $message }}</p>@enderror
</div>

<div class="portal-field">
    <span class="portal-label">{{ __('Salary') }} <span class="portal-optional">{{ __('(optional, strongly recommended)') }}</span></span>
    <div class="portal-form__row portal-form__row--salary">
        <div>
            <label class="sr-only" for="salary_min">{{ __('Salary from (euro)') }}</label>
            <input class="portal-input" id="salary_min" name="salary_min" type="number" inputmode="numeric" min="1" max="1000000" step="1" value="{{ old('salary_min', $vacancy->salary_min) }}" placeholder="{{ __('From, e.g. € 3200') }}">
        </div>
        <div>
            <label class="sr-only" for="salary_max">{{ __('Salary up to (euro)') }}</label>
            <input class="portal-input" id="salary_max" name="salary_max" type="number" inputmode="numeric" min="1" max="1000000" step="1" value="{{ old('salary_max', $vacancy->salary_max) }}" placeholder="{{ __('Up to, e.g. € 4500') }}">
        </div>
        <div>
            <label class="sr-only" for="salary_period">{{ __('Period') }}</label>
            <select class="portal-select-multiselect" id="salary_period" name="salary_period" data-placeholder="{{ __('Period') }}" data-no-search="1">
                @foreach (\App\Models\Vacancy::SALARY_PERIODS as $value => $label)
                    <option value="{{ $value }}" @selected(old('salary_period', $vacancy->salary_period ?? 'month') === $value)>{{ ucfirst(__($label)) }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <p class="portal-help">{{ __('Gross amounts in euros.') }}</p>
    @error('salary_min')<p class="portal-field__error">{{ $message }}</p>@enderror
    @error('salary_max')<p class="portal-field__error">{{ $message }}</p>@enderror
</div>

<div class="portal-field">
    <label class="portal-label" for="hours_per_week">{{ __('Hours per week') }} <span class="portal-optional">{{ __('(optional)') }}</span></label>
    <input class="portal-input" id="hours_per_week" name="hours_per_week" type="number" inputmode="numeric" min="1" max="80" step="1" value="{{ old('hours_per_week', $vacancy->hours_per_week) }}" placeholder="{{ __('E.g. 32') }}">
    @error('hours_per_week')<p class="portal-field__error">{{ $message }}</p>@enderror
</div>

<div class="portal-field">
    <label class="portal-label" for="description">{{ __('Job description') }}</label>
    <textarea class="portal-textarea" id="description" name="description" rows="12" required data-editor-height="360px" placeholder="{{ __('What will you do? Who are you? What do we offer?') }}">{{ old('description', $vacancy->description) }}</textarea>
    <p class="portal-help">{{ __('Tip: use short paragraphs and clear subheadings.') }}</p>
    @error('description')<p class="portal-field__error">{{ $message }}</p>@enderror
</div>

<div class="portal-field">
    <label class="portal-label" for="apply_url">{{ __('Link to the job on your website') }} <span class="portal-optional">{{ __('(optional)') }}</span></label>
    <input class="portal-input" id="apply_url" name="apply_url" type="url" value="{{ old('apply_url', $vacancy->apply_url) }}" placeholder="https://...">
    <p class="portal-help">{{ __('The job or application page on your own website.') }}</p>
    @error('apply_url')<p class="portal-field__error">{{ $message }}</p>@enderror
</div>

<div class="portal-field">
    <label class="portal-label" for="expires_at">{{ __('Closing date') }} <span class="portal-optional">{{ __('(optional)') }}</span></label>
    <input class="portal-input" id="expires_at" name="expires_at" type="date" value="{{ old('expires_at') }}" min="{{ now('Europe/Brussels')->format('Y-m-d') }}">
    <p class="portal-help">
        {{ __('After this date the job goes offline automatically. Empty? Then it stays online until you email us to take it offline.') }}
    </p>
    @error('expires_at')<p class="portal-field__error">{{ $message }}</p>@enderror
</div>
