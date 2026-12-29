{{-- Botbescherming (App\Support\RegistrationGuard). $honeypotId alleen nodig als het formulier vaker op één pagina staat. --}}
@php($honeypotId ??= \App\Support\RegistrationGuard::HONEYPOT_FIELD)
<input type="hidden" name="{{ \App\Support\RegistrationGuard::STARTED_AT_FIELD }}" value="{{ $startedAt ?? \App\Support\RegistrationGuard::startedAtToken() }}">
<div class="registration-honeypot" aria-hidden="true">
    <label for="{{ $honeypotId }}">{{ __('Leave this field empty') }}</label>
    <input id="{{ $honeypotId }}" name="{{ \App\Support\RegistrationGuard::HONEYPOT_FIELD }}" type="text" tabindex="-1" autocomplete="off">
</div>
