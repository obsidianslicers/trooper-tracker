{{--
    The analytics services this site turned on, behind one interface: window.TrackerAnalytics.
    Each service's view registers an adapter with use(); identify, reset, tag and track then go to
    every adapter that has that method. Core announces what members do as `tracker:action` events
    on window, which go to track(); another plugin can also call
    window.TrackerAnalytics?.track('signed_up', { shift: 12 }).
--}}
<script>
    (function () {
        var adapters = [];
        var call = function (method, args) {
            adapters.forEach(function (adapter) {
                if (typeof adapter[method] !== 'function') {
                    return;
                }
                //  one service failing never breaks the page or the other services
                try {
                    adapter[method].apply(adapter, args);
                } catch (error) {}
            });
        };

        window.TrackerAnalytics = {
            options: @js($analytics_options),
            use: function (adapter) { adapters.push(adapter); },
            identify: function (id, traits) { call('identify', [String(id), traits || {}]); },
            reset: function () { call('reset', []); },
            tag: function (key, value) { call('tag', [key, String(value)]); },
            track: function (name, properties) { call('track', [name, properties || {}]); },
        };
    })();
</script>
@foreach ($analytics_services as $analytics_service)
    @include($analytics_service->view(), $analytics_service->data())
@endforeach
<script>
    (function (analytics) {
        var storage_key = 'tracker-analytics-member';
        var member = analytics.options.member;

        //  storage can be off (private windows, strict settings): then it remembers nobody
        var storage = function (action) {
            try {
                return action(window.localStorage);
            } catch (error) {
                return null;
            }
        };

        //  identify on every page (Clarity asks for that); once nobody is signed in, forget the
        //  last member, so the next person on a shared computer isn't counted as them
        var sync = function (id) {
            if (id !== null) {
                analytics.identify(id, member && member.id === id ? { role: member.role } : {});
                storage(function (local) { local.setItem(storage_key, id); });
            } else if (storage(function (local) { return local.getItem(storage_key); }) !== null) {
                analytics.reset();
                storage(function (local) { local.removeItem(storage_key); });
            }
        };

        analytics.tag('environment', analytics.options.environment);

        //  what members do, as core announces it once the server has accepted it
        window.addEventListener('tracker:action', function (event) {
            if (event.detail && event.detail.name) {
                analytics.track(event.detail.name, event.detail.properties);
            }
        });

        sync(member ? member.id : null);

        //  Svelte pages change without a page load (signing out included): Inertia announces each
        document.addEventListener('inertia:navigate', function (event) {
            var user = event.detail.page.props.user;

            sync(analytics.options.identify && user && user.id ? String(user.id) : null);
        });
    })(window.TrackerAnalytics);
</script>
