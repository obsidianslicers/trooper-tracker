<div class="container-fluid border-top anniversary-controls">
    <div class="d-flex flex-wrap justify-content-center justify-content-md-end align-items-center small py-2">
        <span class="text-muted">
            {{ __("anniversary-50::celebration.Today's theme: :name", ['name' => __('anniversary-50::celebration.50 years of Star Wars')]) }}
        </span>
        <button type="button"
                class="btn btn-link btn-sm anniversary-on"
                data-anniversary-action="replay">{{ __('anniversary-50::celebration.Replay the entrance') }}</button>
        <button type="button"
                class="btn btn-link btn-sm anniversary-on"
                aria-pressed="false"
                data-anniversary-action="pause">{{ __('anniversary-50::celebration.Pause the background') }}</button>
        <button type="button"
                class="btn btn-link btn-sm anniversary-on"
                data-anniversary-action="off">{{ __('anniversary-50::celebration.Use my own theme') }}</button>
        <button type="button"
                class="btn btn-link btn-sm anniversary-off"
                data-anniversary-action="on">{{ __('anniversary-50::celebration.Turn it back on') }}</button>
    </div>
</div>
