<script lang="ts">
    import { onMount } from 'svelte';

    interface Props {
        value: number;
        format: (value: number) => string;
        /** Milliseconds to count for. */
        duration?: number;
        delay?: number;
    }

    let { value, format, duration = 1600, delay = 250 }: Props = $props();

    let shown = $state(0);

    onMount(() => {
        if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) {
            shown = value;

            return;
        }

        let frame = 0;
        const started = performance.now() + delay;
        const step = (now: number): void => {
            const progress = Math.min(Math.max((now - started) / duration, 0), 1);
            shown = value * (1 - Math.pow(1 - progress, 3));
            frame = progress < 1 ? requestAnimationFrame(step) : 0;
        };

        frame = requestAnimationFrame(step);

        return () => cancelAnimationFrame(frame);
    });
</script>

<span class="count-up">{format(Math.round(shown))}</span>

<style>
    .count-up {
        font-variant-numeric: tabular-nums;
    }
</style>
