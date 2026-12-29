{{-- Sollicitatieformulier op de vacaturepagina. --}}
<form method="POST" action="{{ Taal::route('vacancies.respond', $vacancy) }}" enctype="multipart/form-data" novalidate>
    @csrf
    @include('partials.spam-guard', ['honeypotId' => \App\Support\RegistrationGuard::HONEYPOT_FIELD.'_'.$vacancy->id])

        <div class="respond-form__grid">
            @foreach ([
                'first_name' => [__('First name'), 'text', 'given-name'],
                'last_name' => [__('Last name'), 'text', 'family-name'],
                'phone' => [__('Phone number'), 'tel', 'tel'],
                'email' => [__('Email address'), 'email', 'email'],
            ] as $field => [$label, $type, $autocomplete])
                <div class="respond-form__field">
                    <label class="respond-form__label" for="{{ $field }}_{{ $vacancy->id }}">{{ $label }}</label>
                    <input id="{{ $field }}_{{ $vacancy->id }}" name="{{ $field }}" type="{{ $type }}" class="respond-form__input" autocomplete="{{ $autocomplete }}" required value="{{ $isOldInput ? old($field) : '' }}">
                    @if ($isOldInput)
                        @error($field)
                            <p class="respond-form__error">{{ $message }}</p>
                        @enderror
                    @endif
                </div>
            @endforeach
        </div>

    <div class="respond-form__field">
        <label class="respond-form__label" for="message_{{ $vacancy->id }}">{{ __('Motivation') }}</label>
        <textarea id="message_{{ $vacancy->id }}" name="message" class="respond-form__textarea" rows="5" minlength="20" required placeholder="{{ __('Explain why you are interested in this job...') }}">{{ $isOldInput ? old('message') : '' }}</textarea>
        @if ($isOldInput)
            @error('message')
                <p class="respond-form__error">{{ $message }}</p>
            @enderror
        @endif
    </div>

    <div class="respond-form__field">
        <span class="respond-form__label">CV <span class="respond-form__optional">{{ __('(optional)') }}</span></span>
        <label class="respond-form__upload" for="cv_{{ $vacancy->id }}" data-upload>
            <i class="ph ph-upload-simple" aria-hidden="true"></i>
            <span data-upload-label>{{ __('Click to upload your CV') }}</span>
            <span class="respond-form__upload-hint">{{ __('PDF or Word, max. 5 MB') }}</span>
            <input id="cv_{{ $vacancy->id }}" name="cv" type="file" accept=".pdf,.doc,.docx" class="sr-only" data-upload-input>
        </label>
        @if ($isOldInput)
            @error('cv')
                <p class="respond-form__error">{{ $message }}</p>
            @enderror
        @endif
    </div>

        @include('partials.math-question', [
            'mathId' => \App\Support\RegistrationGuard::MATH_FIELD.'_'.$vacancy->id,
            'showMathError' => $isOldInput,
            'mathClasses' => ['field' => 'respond-form__field', 'label' => 'respond-form__label', 'input' => 'respond-form__input respond-form__input--short', 'error' => 'respond-form__error'],
        ])

    <div class="respond-form__footer">
        <button type="submit" class="btn btn-primary">{{ __('Send application') }}</button>
    </div>
</form>
