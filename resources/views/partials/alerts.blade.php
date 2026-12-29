@if ($errors->any())
    <div class="alert alert-danger">
        <p class="portal-alert-title">{{ __('Please check your input:') }}</p>
        <ul class="portal-list-reset">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
