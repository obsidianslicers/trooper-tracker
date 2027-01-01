@auth
    <li class="nav-item dropdown"
        data-notification-bell="{{ route('account.notification-bell') }}">
        <a class="nav-link {{ request()->routeIs('account.push-notifications') ? 'active' : '' }}"
           href="#"
           role="button"
           data-bs-toggle="dropdown"
           aria-expanded="false">
            <span class="position-relative">
                <i class="fa fa-fw fa-bell"
                   aria-hidden="true"></i>
                @if($navbar_badge_count > 0)
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"
                          style="font-size: 0.6rem;"
                          aria-hidden="true">
                        {{ $navbar_badge_count > 99 ? '99+' : $navbar_badge_count }}
                    </span>
                @endif
            </span>
            <span class="d-lg-none ms-1">{{ __('layout.Notifications') }}</span>
            <span class="visually-hidden d-none d-lg-inline">{{ __('layout.Notifications') }}</span>
            @if($navbar_badge_count > 0)
                <span class="visually-hidden">{{ __('layout.(:count new)', ['count' => $navbar_badge_count]) }}</span>
            @endif
        </a>

        <div class="dropdown-menu dropdown-menu-end p-0 notifications-menu">
            <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                <span class="fw-semibold">{{ __('layout.Notifications') }}</span>
                @if($navbar_notifications->isNotEmpty())
                    <form method="POST"
                          action="{{ route('account.push-notifications.clear') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="btn btn-sm btn-outline-secondary btn-secondary-action">
                            {{ __('layout.Clear all') }}
                        </button>
                    </form>
                @endif
            </div>

            @pluginSlot('navbar.notifications')

            @if($navbar_troops_to_confirm->isNotEmpty())
                <div class="border-bottom troops-to-confirm">
                    <div class="px-3 pt-2 small fw-semibold">{{ __('layout.Did you make it?') }}</div>
                    @foreach($navbar_troops_to_confirm as $event_trooper)
                        <div class="px-3 py-2">
                            @include('partials.inc.troop-to-confirm')
                        </div>
                    @endforeach
                    @if($navbar_troops_to_confirm_count > $navbar_troops_to_confirm->count())
                        <a class="dropdown-item small pb-2"
                           href="{{ route('account.push-notifications') }}">
                            {{ __('layout.See all :count troops to confirm', ['count' => $navbar_troops_to_confirm_count]) }}
                        </a>
                    @endif
                </div>
            @endif

            @forelse($navbar_notifications as $notification)
                <form method="POST"
                      action="{{ route('account.push-notifications.read', $notification) }}">
                    @csrf
                    <button type="submit"
                            class="dropdown-item d-flex justify-content-between align-items-start gap-3 py-2 text-wrap
                                   {{ $notification->isUnread() ? 'notification-unread fw-semibold' : '' }}">
                        <div>
                            <div>{{ $notification->title }}</div>
                            <div class="fw-normal small opacity-75 mt-1 text-break">{{ $notification->body }}</div>
                        </div>
                        <small class="fw-normal opacity-75 text-nowrap"
                               title="{{ \App\Support\ExactTime::of($notification->created_at) }}">
                            {{ $notification->created_at->diffForHumans(short: true) }}
                        </small>
                    </button>
                </form>
            @empty
                @if($navbar_troops_to_confirm->isEmpty())
                    <p class="small opacity-75 px-3 py-3 mb-0">{{ __('layout.No notifications yet.') }}</p>
                @endif
            @endforelse

            <a class="dropdown-item text-center small border-top py-2"
               href="{{ route('account.push-notifications') }}">
                {{ __('layout.See all notifications') }}
            </a>
        </div>
    </li>
@endauth
