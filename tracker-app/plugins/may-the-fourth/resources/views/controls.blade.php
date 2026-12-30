<div class="container-fluid border-top takeover-controls">
    <div class="d-flex flex-wrap justify-content-center justify-content-md-end align-items-center small py-2">
        <span class="text-muted">
            {{ __("may-the-fourth::takeover.Today's theme: :name", ['name' => $takeover->label()]) }}
        </span>
        <button type="button"
                class="btn btn-link btn-sm takeover-on"
                data-takeover-action="replay">{{ __('may-the-fourth::takeover.Replay the entrance') }}</button>
        <button type="button"
                class="btn btn-link btn-sm takeover-on"
                aria-pressed="false"
                data-takeover-action="pause">{{ __('may-the-fourth::takeover.Pause the background') }}</button>
        <button type="button"
                class="btn btn-link btn-sm takeover-on"
                data-takeover-action="off">{{ __('may-the-fourth::takeover.Use my own theme') }}</button>
        <button type="button"
                class="btn btn-link btn-sm takeover-off"
                data-takeover-action="on">{{ __('may-the-fourth::takeover.Turn it back on') }}</button>
    </div>
</div>
