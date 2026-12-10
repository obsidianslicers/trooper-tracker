<footer>
    <div class="container-fluid pt-4 border-top"
         style="margin-top: 128px;">
        <div class="row text-center text-md-start">

            <!-- Clubs -->
            <div class="col-md-4 mb-3">
                <h2 class="h5 mb-4 text-muted">{{ __('layout.Star Wars Clubs') }}</h2>
                <ul class="list-unstyled">
                    <li class="my-2">
                        <a href="https://www.501st.com"
                           target="_blank"
                           rel="noopener">
                            <img class="me-2 rounded-circle overflow-hidden"
                                 src="{{ url('img/icons/501st-legion-128x128.png') }}"
                                 alt=""
                                 height="32px"
                                 width="32px" />
                            501st Legion
                        </a>
                    </li>
                    <li class="my-2">
                        <a href="https://www.rebellegion.com"
                           target="_blank"
                           rel="noopener">
                            <img class="me-2 rounded-circle overflow-hidden"
                                 src="{{ url('img/icons/rebel-legion-128x128.png') }}"
                                 alt=""
                                 height="32px"
                                 width="32px" />
                            Rebel Legion
                        </a>
                    </li>
                    <li class="my-2">
                        <a href="https://mandalorianmercs.org"
                           target="_blank"
                           rel="noopener">
                            <img class="me-2 rounded-circle overflow-hidden"
                                 src="{{ url('img/icons/mandalorian-mercs-128x128.png') }}"
                                 alt=""
                                 height="32px"
                                 width="32px" />
                            Mandalorian Mercs
                        </a>
                    </li>
                    <li class="my-2">
                        <a href="https://www.thedarkempire.org"
                           target="_blank"
                           rel="noopener">
                            <img class="me-2 rounded-circle overflow-hidden"
                                 src="{{ url('img/icons/dark-empire-128x128.png') }}"
                                 alt=""
                                 height="32px"
                                 width="32px" />
                            The Dark Empire
                        </a>
                    </li>
                    <li class="my-2">
                        <a href="https://www.astromech.net"
                           target="_blank"
                           rel="noopener">
                            <img class="me-2 rounded-circle overflow-hidden"
                                 src="{{ url('img/icons/droid-builders-128x128.png') }}"
                                 alt=""
                                 height="32px"
                                 width="32px" />
                            Droid Builders
                        </a>
                    </li>
                    <li class="my-2">
                        <a href="https://www.saberguild.org"
                           target="_blank"
                           rel="noopener">
                            <img class="me-2 rounded-circle overflow-hidden"
                                 src="{{ url('img/icons/saber-128x128.png') }}"
                                 alt=""
                                 height="32px"
                                 width="32px" />
                            Saber Guild
                        </a>
                    </li>
                    <li class="my-2">
                        <a href="https://www.galactic-academy.net"
                           target="_blank"
                           rel="noopener">
                            <img class="me-2 rounded-circle overflow-hidden"
                                 src="{{ url('img/icons/galactic-academy-128x128.png') }}"
                                 alt=""
                                 height="32px"
                                 width="32px" />
                            Galactic Academy
                        </a>
                    </li>
                    @pluginSlot('footer.clubs')
                </ul>
            </div>

            <!-- Code Contribution -->
            <div class="col-md-4 mb-3">
                <h2 class="h5 mb-3 text-muted">{{ __('layout.Contribute') }}</h2>
                <ul class="list-unstyled">
                    <li class="my-2">
                        <a href="https://github.com/obsidianslicers/trooper-tracker"
                           target="_blank"
                           rel="noopener">
                            <i class="fa-brands fa-github me-2"></i>
                            {{ __('layout.GitHub Repository') }}
                        </a>
                    </li>
                    <li class="my-2">
                        <a href="https://github.com/obsidianslicers/trooper-tracker?tab=contributing-ov-file#readme"
                           target="_blank"
                           rel="noopener">
                            <i class="fa-solid fa-code-branch me-2"></i>
                            {{ __('layout.How to Contribute') }}
                        </a>
                    </li>
                    <li class="my-2">
                        <a href="{{ route('faq') }}">
                            <i class="fa-solid fa-circle-question me-2"></i>
                            {{ __('layout.FAQ & Help') }}
                        </a>
                    </li>
                    <li class="my-2">
                        <a href="https://github.com/obsidianslicers/trooper-tracker/issues"
                           target="_blank"
                           rel="noopener">
                            <i class="fa-solid fa-bug me-2"></i>
                            {{ __('layout.Report Issues') }}
                        </a>
                    </li>
                    @pluginSlot('footer.links')
                </ul>
            </div>

            <!-- Credits / Branding -->
            <div class="col-md-4 mb-3 text-center text-md-start">
                <h2 class="h5 mb-3 text-muted">{{ __('layout.The Obsidian Slicers') }}</h2>
                <ul class="list-unstyled">
                    <li class="my-2">
                        <a href="https://mattdrennan.com">
                            Matthew Drennan <span class="text-muted">(TK52233)</span>
                        </a>
                    </li>
                    <li class="my-2">
                        <a href="https://www.501st.com/member/51399/">
                            Stu Ellerbusch <span class="text-muted">(BH51399)</span>
                        </a>
                    </li>
                    <li class="my-2">
                        <a href="https://www.501st.com/member/60421/">
                            Ben Rothman <span class="text-muted">(TK60421)</span>
                        </a>
                    </li>
                    @pluginSlot('footer.credits')
                    <li class="mt-5">
                        <p class="text-muted">
                            <a href="https://github.com/obsidianslicers"
                               class="float-start mb-2 me-2"
                               target="_blank"
                               rel="noopener">
                                <img src="{{ url('img/icons/obsidian-slicers-64x64.png') }}"
                                     alt="{{ __('layout.Obsidian Slicers logo') }}"
                                     class="img-fluid rounded d-block">
                            </a>
                            {!! __('layout.The <strong>Obsidian Slicers</strong> maintain the code of the tracker, ensuring it stays lean, reliable, and future-proof for contributors.') !!}
                        </p>
                    </li>
                </ul>
            </div>

        </div>
    </div>

    @if(Auth::check() && Auth::user() != null)
        <div class="container-fluid border-top mt-3">
            <div class="row align-items-end small text-muted py-2">
                <div class="col-12 text-md-end">
                    {{ __('layout.Logged in as:') }}
                    <a href="{{ route('account.index') }}">
                        <strong>{{ Auth::user()->display_name }}</strong>
                    </a>
                    <span class="text-black-50 d-none d-sm-inline">|</span>
                    {{ __('layout.Theme:') }}
                    <a href="{{ route('account.index') }}">
                        <strong>{{ (Auth::user()->theme ?? \App\Enums\TrooperTheme::STORMTROOPER)->label() }}</strong>
                    </a>
                    @if(config('app.version'))
                        <span class="text-black-50 d-none d-sm-inline">|</span>
                        {{ __('layout.Version:') }}
                        <a href="https://github.com/obsidianslicers/trooper-tracker">
                            <strong>{{ config('app.version') ?? 'N/A' }}</strong>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    @pluginSlot('footer.bottom')
</footer>
