{{--
    Clarity's tag loader, as Microsoft's own @microsoft/clarity package injects it: it queues calls
    until the tag loads from clarity.ms. Then the TrackerAnalytics adapter.
--}}
<script>
    (function (c, l, a, r, i, t, y) {
        c[a] = c[a] || function () { (c[a].q = c[a].q || []).push(arguments); };
        t = l.createElement(r); t.async = 1; t.src = 'https://www.clarity.ms/tag/' + i;
        y = l.getElementsByTagName(r)[0]; y.parentNode.insertBefore(t, y);
    })(window, document, 'clarity', 'script', @js($analytics_clarity_project_id));

    (function (analytics) {
        if (analytics.options.maskText) {
            //  masks the element and everything in it, over the project's masking mode
            document.documentElement.setAttribute('data-clarity-mask', 'true');
        }

        analytics.use({
            //  Clarity hashes the id in the browser; no friendly name, so no member's name is sent
            identify: function (id, traits) {
                clarity('identify', id);
                Object.keys(traits).forEach(function (key) { clarity('set', key, String(traits[key])); });
            },
            tag: function (key, value) { clarity('set', key, value); },
            //  Clarity's events are names only
            track: function (name) { clarity('event', name); },
        });
    })(window.TrackerAnalytics);
</script>
