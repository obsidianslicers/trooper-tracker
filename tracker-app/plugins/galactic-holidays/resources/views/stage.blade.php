@use('TroopTracker\Plugins\GalacticHolidays\Enums\Holiday')
<canvas class="takeover-layer takeover-backdrop"
        aria-hidden="true"></canvas>
<canvas class="takeover-layer takeover-stage"
        aria-hidden="true"></canvas>
<div class="takeover-layer takeover-words"
     aria-hidden="true"><span>{{ $holiday->greeting() }}</span></div>
<button type="button"
        class="takeover-layer takeover-skip btn btn-outline-light"
        data-takeover-action="skip">{{ __('galactic-holidays::takeover.Skip') }}</button>
@if ($holiday === Holiday::FIFTH)
    <div class="takeover-layer takeover-banner"
         role="status">
        <strong>{{ __('galactic-holidays::takeover.The Empire has seized this site') }}</strong>
        <span>{{ __('galactic-holidays::takeover.Light side access is revoked. Trooping continues as ordered.') }}</span>
    </div>
@endif
