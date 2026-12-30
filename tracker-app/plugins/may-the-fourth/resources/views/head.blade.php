{{-- Runs before the page is painted, so the trooper's own theme never flashes first. "waiting"
     holds the page for the entrance; the timer lets go of it if the script never arrives. --}}
<script>
    (function (root, day, date, endsAt) {
        var read = function (key) {
            try { return localStorage.getItem(key); } catch (error) { return null; }
        };

        root.dataset.takeoverDay = day;
        root.dataset.takeoverDate = date;

        if (endsAt) root.dataset.takeoverEndsAt = endsAt;
        if (read('tracker-takeover-off') === date + day) return;

        var seen = read('tracker-takeover-seen') === date + day;
        var still = matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (seen || still) {
            root.dataset.takeover = day;
            return;
        }

        root.dataset.entrance = 'waiting';
        if (day === 'fourth') root.dataset.takeover = day;

        setTimeout(function () {
            if (root.dataset.entrance !== 'waiting') return;
            root.dataset.takeover = day;
            delete root.dataset.entrance;
        }, 8000);
    })(document.documentElement, @js($takeover->value), @js($takeover_date), @js($takeover_ends_at));
</script>
@vite('plugins/may-the-fourth/resources/svelte/may-the-fourth.ts')
