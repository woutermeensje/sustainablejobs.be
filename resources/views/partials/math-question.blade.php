{{-- Rekensommetje tegen spambots; zie App\Support\RegistrationGuard::mathQuestion(). Elke keer een nieuwe som, ook na een fout antwoord.
     Optioneel: $mathId (uniek id als er meer formulieren op de pagina staan), $showMathError (alleen de foutmelding bij het
     formulier dat verstuurd is) en $mathClasses (CSS-klassen van het formulier waarin de som staat). --}}
@php
    $math = \App\Support\RegistrationGuard::mathQuestion();
    $mathId ??= \App\Support\RegistrationGuard::MATH_FIELD;
    $showMathError ??= true;
    $mathClasses = ($mathClasses ?? []) + ['field' => 'form-field', 'label' => '', 'input' => 'form-input', 'error' => 'form-error'];
@endphp
<div class="{{ $mathClasses['field'] }}">
    <label class="{{ $mathClasses['label'] }}" for="{{ $mathId }}">{{ __('What is :sum?', ['sum' => $math['question']]) }}</label>
    <input class="{{ $mathClasses['input'] }}" id="{{ $mathId }}" name="{{ \App\Support\RegistrationGuard::MATH_FIELD }}" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="2" autocomplete="off" required>
    <input type="hidden" name="{{ \App\Support\RegistrationGuard::MATH_TOKEN_FIELD }}" value="{{ $math['token'] }}">
    @if ($showMathError)
        @error(\App\Support\RegistrationGuard::MATH_FIELD)<p class="{{ $mathClasses['error'] }}">{{ $message }}</p>@enderror
    @endif
</div>
