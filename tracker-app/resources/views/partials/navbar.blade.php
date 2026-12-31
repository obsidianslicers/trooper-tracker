<nav class="navbar navbar-expand-lg navbar-dark bg-dark"
     aria-label="{{ __('layout.Main') }}">
    <div class="container-fluid">
        @include('partials.inc.navbar-brand')
        @pluginSlot('navbar.brand')
        @auth
            @if(Auth::user()->membership_status?->value === 'active')
                {{-- On narrow screens, beside the menu button rather than inside the menu. --}}
                @php
                    $navbar_compact = trim(app(\App\Plugins\PluginSlots::class)
                        ->render('navbar.compact', get_defined_vars()));
                @endphp
                @if($navbar_compact !== '')
                    <ul class="navbar-nav flex-row ms-auto me-2 d-lg-none">
                        {!! $navbar_compact !!}
                    </ul>
                @endif
            @endif
        @endauth
        <button class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbarNav"
                aria-controls="navbarNav"
                aria-expanded="false"
                aria-label="{{ __('layout.Toggle navigation') }}">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse"
             id="navbarNav">
            @auth
                @if(Auth::user()->membership_status?->value === 'active')
                    <form method="GET"
                          action="{{ route('search.all') }}"
                          class="navbar-search d-flex ms-2 me-auto my-1 my-lg-0 allow-enter-keypress"
                          role="search"
                          aria-label="{{ __('layout.Site search') }}">
                        <div class="input-group input-group-sm flex-nowrap">
                            <input type="search"
                                   name="q"
                                   value="{{ request()->query('q') }}"
                                   placeholder="{{ __('layout.Search troopers, events, IDs...') }}"
                                   class="form-control form-control-sm"
                                   aria-label="{{ __('layout.Search') }}" />
                            <button type="submit"
                                    class="btn btn-outline-secondary btn-sm"
                                    aria-label="{{ __('layout.Search') }}">
                                <i class="fa fa-fw fa-search"></i>
                            </button>
                        </div>
                    </form>
                @endif
            @endauth
            <ul class="navbar-nav navbar-links ms-auto">
                @auth
                    @if(Auth::user()->membership_status?->value === 'active')
                        @pluginSlot('navbar.start')
                    @endif
                @endauth
                @include('partials.inc.navbar-events')
                @include('partials.inc.navbar-service-records')
                @auth
                @include('partials.inc.navbar-account')
                @unless(Auth::user()->is_denied || Auth::user()->is_pending)
                @include('partials.inc.navbar-notifications')
                @pluginSlot('navbar.member-links')
                @role(['system_owner', 'staff_officer', 'moderator'])
                    <x-nav-link :url="route('admin.dashboard')"
                                :active="request()->routeIs('admin.*')">
                        <span class="text-warning">
                            {{ __('layout.Command Staff') }}
                        </span>
                    </x-nav-link>
                    @endrole
                    @endunless
                @else
                @include('partials.inc.navbar-auth')
                @endauth
                @pluginSlot('navbar.links')
                <x-nav-link :url="route('faq')"
                            :active="request()->routeIs('faq')">
                    {{ __('layout.Help') }}
                </x-nav-link>
            </ul>
        </div>
    </div>
</nav>