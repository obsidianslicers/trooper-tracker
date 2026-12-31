<div class="container-fluid border-top takeover-controls">
    <div class="d-flex flex-wrap justify-content-center justify-content-md-end align-items-center small py-2">
        <span class="text-muted">
            {{ __("galactic-holidays::takeover.Today's theme: :name", ['name' => $holiday->label()]) }}
        </span>
        <button type="button"
                class="btn btn-link btn-sm takeover-on"
                data-takeover-action="replay">{{ __('galactic-holidays::takeover.Replay the entrance') }}</button>
        <button type="button"
                class="btn btn-link btn-sm takeover-on"
                aria-pressed="false"
                data-takeover-action="pause">{{ __('galactic-holidays::takeover.Pause the background') }}</button>
        <button type="button"
                class="btn btn-link btn-sm takeover-on"
                data-takeover-action="off">{{ __('galactic-holidays::takeover.Use my own theme') }}</button>
        <button type="button"
                class="btn btn-link btn-sm takeover-off"
                data-takeover-action="on">{{ __('galactic-holidays::takeover.Turn it back on') }}</button>
    </div>
</div>
