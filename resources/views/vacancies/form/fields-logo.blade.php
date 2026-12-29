{{-- Bedrijfslogo (verplicht), met voorbeeld na het kiezen. --}}
<div class="portal-field">
    <span class="portal-label">{{ __('Company logo') }}</span>
    <p class="portal-help">{{ __('Required: we show the logo with your job on the job board.') }}</p>
    <div class="portal-field--photo-block">
        <label class="file-field" for="logo">
            <span class="file-icon"><i class="ph ph-image"></i></span>
            <span class="file-text">
                <span class="file-title" data-file-label>{{ __('Choose logo') }}</span>
                <span class="file-subtitle">{{ __('PNG, JPG or WebP, max. 2 MB') }}</span>
            </span>
            <span class="file-cta">{{ __('Upload') }}</span>
        </label>
        <input class="file-input" id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp" required data-logo-input>
        <img class="vacancy-logo-preview" src="" alt="{{ __('Logo preview') }}" data-logo-preview hidden>
    </div>
    <p class="portal-field__error" data-error-for="logo" @unless ($errors->has('logo')) hidden @endunless>{{ $errors->first('logo') ?: __('Please upload your company logo: we show it with your job.') }}</p>
    <p class="portal-help">{{ __('Tip: use a square logo for the best result.') }}</p>
</div>
