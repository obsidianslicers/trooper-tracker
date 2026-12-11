<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="assistant-faq-prompt card mb-4">
            <div class="card-body d-flex flex-column flex-sm-row align-items-sm-center gap-3">
                <i class="fa fa-fw fa-comments fa-2x text-primary d-none d-sm-block" aria-hidden="true"></i>
                <div class="flex-grow-1">
                    <div class="fw-bold">{{ __('assistant::assistant.Can\'t find your answer?') }}</div>
                    <div class="text-muted small">
                        {{ __('assistant::assistant.Type your question in your own words and get a short answer, with a link to the page that helps.') }}
                    </div>
                </div>
                <button type="button"
                        class="btn btn-primary text-nowrap"
                        data-assistant-open
                        aria-haspopup="dialog"
                        aria-controls="assistant-drawer">
                    <i class="fa fa-fw fa-comments me-1"></i>{{ __('assistant::assistant.Ask a question') }}
                </button>
            </div>
        </div>
    </div>
</div>
