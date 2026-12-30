{{-- Runs before the page is painted, so the page never shows without the celebration first.
     "waiting" holds the page for the entrance; the timer lets go of it if the script never
     arrives. Another takeover already on this page (May the Fourth) keeps it. --}}
<script>
    (function (root, date, endsAt) {
        if (root.dataset.takeoverDay) return;

        var read = function (key) {
            try { return localStorage.getItem(key); } catch (error) { return null; }
        };

        root.dataset.anniversaryDate = date;

        if (endsAt) root.dataset.anniversaryEndsAt = endsAt;
        if (read('tracker-anniversary-off') === date) return;

        root.dataset.anniversary = 'on';

        if (read('tracker-anniversary-seen') === date) return;
        if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        root.dataset.anniversaryEntrance = 'waiting';

        setTimeout(function () {
            if (root.dataset.anniversaryEntrance === 'waiting') delete root.dataset.anniversaryEntrance;
        }, 8000);
    })(document.documentElement, @js($anniversary_date), @js($anniversary_ends_at));
</script>
@vite('plugins/anniversary-50/resources/svelte/anniversary-50.ts')
