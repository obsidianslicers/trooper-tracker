<div class="ff-bar"
     data-ff-keep>
    <div class="ff-bar-on">
        <span class="ff-bar-elbow"
              aria-hidden="true"></span>
        <p class="ff-bar-log">
            <strong>{{ __('final-frontier::frontier.Captain\'s log, stardate :stardate.', ['stardate' => $stardate]) }}</strong>
            {{ __('final-frontier::frontier.'.$log_entry) }}
        </p>
        <button type="button"
                class="btn btn-sm btn-link ff-bar-switch"
                data-ff-action="off">{{ __('final-frontier::frontier.Back to a galaxy far, far away') }}</button>
    </div>
    <div class="ff-bar-off small text-muted">
        {{ __('final-frontier::frontier.Starship mode is off for you today.') }}
        <button type="button"
                class="btn btn-sm btn-link p-0 align-baseline"
                data-ff-action="on">{{ __('final-frontier::frontier.Turn it back on') }}</button>
    </div>
</div>
