@if ($missions !== [])
    <section class="ff-missions mb-4"
             aria-labelledby="ff-missions-title"
             data-ff-keep>
        <h2 id="ff-missions-title"
            class="h5 text-uppercase pb-2 mb-3">{{ __('galactic-holidays::frontier.Priority away missions') }}</h2>
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
            @foreach($missions as $mission)
                <div class="col">
                    <article class="card h-100 ff-mission">
                        <div class="card-header d-flex align-items-center gap-2">
                            <i class="fa fa-fw {{ $mission['icon'] }} fa-lg"
                               aria-hidden="true"></i>
                            <span class="fw-semibold">{{ __('galactic-holidays::missions.'.$mission['name']) }}</span>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <div class="small mb-1">
                                <i class="fa fa-fw fa-location-dot me-1"
                                   aria-hidden="true"></i>{{ __('galactic-holidays::missions.'.$mission['place']) }}
                            </div>
                            <div class="small mb-2">
                                <i class="fa fa-fw fa-clock me-1"
                                   aria-hidden="true"></i>{{ __('galactic-holidays::frontier.0900 hours') }}
                            </div>
                            <p class="mb-3">{{ __('galactic-holidays::missions.'.$mission['briefing']) }}</p>
                            <details class="ff-reveal mt-auto">
                                <summary class="btn btn-sm btn-primary">{{ __('galactic-holidays::frontier.Engage') }}</summary>
                                <div class="ff-reveal-body mt-3">
                                    <p class="h5 mb-1">{{ __('galactic-holidays::frontier.April Fools!') }}</p>
                                    <p class="mb-2">{{ __('galactic-holidays::missions.'.$mission['punchline']) }}</p>
                                    <p class="small mb-0">{{ __('galactic-holidays::frontier.Happy April Fools\' Day from the Troop Tracker team. None of these are real, and nothing was signed up for.') }}</p>
                                </div>
                            </details>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    </section>
@endif
