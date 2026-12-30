@use('TroopTracker\Plugins\MayTheFourth\Enums\Takeover')
<canvas class="takeover-layer takeover-backdrop"
        aria-hidden="true"></canvas>
<canvas class="takeover-layer takeover-static"
        aria-hidden="true"></canvas>
<div class="takeover-layer takeover-words"
     aria-hidden="true"><span>{{ $takeover->greeting() }}</span></div>
<button type="button"
        class="takeover-layer takeover-skip btn btn-outline-light"
        data-takeover-action="skip">{{ __('may-the-fourth::takeover.Skip') }}</button>
@if ($takeover === Takeover::FIFTH)
    <div class="takeover-layer takeover-banner"
         role="status">
        <strong>{{ __('may-the-fourth::takeover.The Empire has seized this site') }}</strong>
        <span>{{ __('may-the-fourth::takeover.Light side access is revoked. Trooping continues as ordered.') }}</span>
    </div>
@endif
