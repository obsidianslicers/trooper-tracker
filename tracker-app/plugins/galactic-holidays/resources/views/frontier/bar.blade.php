<div class="ff-bar"
     data-ff-keep>
    <span class="ff-bar-elbow"
          aria-hidden="true"></span>
    <p class="ff-bar-log">
        <strong>{{ __('galactic-holidays::frontier.Captain\'s log, stardate :stardate.', ['stardate' => $stardate]) }}</strong>
        {{ __('galactic-holidays::frontier.'.$log_entry) }}
    </p>
    <button type="button"
            class="btn btn-sm btn-link ff-bar-switch"
            data-takeover-action="off">{{ __('galactic-holidays::frontier.Back to a galaxy far, far away') }}</button>
</div>
