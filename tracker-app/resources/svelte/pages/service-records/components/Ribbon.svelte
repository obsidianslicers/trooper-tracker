<!--
    A milestone as a service ribbon: the colours say which club (or support), the pattern how
    many troops, months or dollars. Decorative, so whatever shows it also names the award in text.
-->
<script lang="ts">
    import { ribbonPattern, spread, starPoints } from "../models/ribbon-pattern";

    let { ribbon, count }: { ribbon: string; count: number } = $props();

    const pattern = $derived(ribbonPattern(ribbon, count));
    const starred = $derived(pattern.mark !== "stripes");
    const edge = $derived(starred ? 3 : 5);
    const star = $derived(pattern.mark === "gold" ? { gap: 11.6, radius: 6.2 } : { gap: 8.6, radius: 4.4 });
</script>

<svg class="ribbon ribbon-{ribbon}" viewBox="0 0 66 20" width="66" height="20" aria-hidden="true">
    <rect class="base" width="66" height="20" />
    <rect class="edge" x="4" width={edge} height="20" />
    <rect class="edge" x={62 - edge} width={edge} height="20" />
    {#if starred}
        <rect class="stripe" x="14" width="38" height="20" />
        <rect class="band" x="15" width="36" height="20" />
    {/if}
    {#if pattern.mark === "stripes"}
        {#each spread(pattern.count, 8) as x (x)}
            <rect class="stripe" x={x - 2} width="4" height="20" />
        {/each}
    {:else if pattern.mark === "501"}
        <rect class="frame" x="1" y="1" width="64" height="18" />
        <text class="gold" x="33" y="15" text-anchor="middle">501</text>
    {:else}
        {#each spread(pattern.count, star.gap) as x (x)}
            <polygon class={pattern.mark} points={starPoints(x, 10, star.radius)} />
        {/each}
    {/if}
</svg>

<style>
    /* One set of colours per club and support ribbon (App\Enums\AchievementRibbon). Each base has at least 3:1
       contrast with the card background of every theme; keep that when changing one. */
    .ribbon {
        --ribbon-base: #aab4c0;
        --ribbon-edge: #18305c;
        --ribbon-stripe: #18305c;

        display: inline-block;
        flex: none;
        border-radius: 2px;
        vertical-align: middle;
    }

    .ribbon-501st {
        --ribbon-base: #e9ebee;
        --ribbon-edge: #17181c;
        --ribbon-stripe: #c4202c;
    }

    .ribbon-rebel-legion {
        --ribbon-base: #de6312;
        --ribbon-edge: #fff0d0;
        --ribbon-stripe: #6b1a10;
    }

    .ribbon-mandalorian-mercs {
        --ribbon-base: #14917a;
        --ribbon-edge: #0b2f2a;
        --ribbon-stripe: #ffe08a;
    }

    .ribbon-dark-empire {
        --ribbon-base: #d62a3d;
        --ribbon-edge: #1a0a0e;
        --ribbon-stripe: #f6dede;
    }

    .ribbon-droid-builders {
        --ribbon-base: #3a75dc;
        --ribbon-edge: #f2f5fa;
        --ribbon-stripe: #0f2350;
    }

    .ribbon-saber-guild {
        --ribbon-base: #c096f7;
        --ribbon-edge: #2a1150;
        --ribbon-stripe: #2a1150;
    }

    .ribbon-galactic-academy {
        --ribbon-base: #f5cb3a;
        --ribbon-edge: #c4202c;
        --ribbon-stripe: #2b3440;
    }

    /* Months with a donation, and amount donated */
    .ribbon-supporter {
        --ribbon-base: #e3b23c;
        --ribbon-edge: #3a2608;
        --ribbon-stripe: #3a2608;
    }

    .ribbon-donor {
        --ribbon-base: #3a9ec2;
        --ribbon-edge: #0c2430;
        --ribbon-stripe: #f4d774;
    }

    .base {
        fill: var(--ribbon-base);
    }

    .edge {
        fill: var(--ribbon-edge);
    }

    .stripe {
        fill: var(--ribbon-stripe);
    }

    .band {
        fill: #14161b;
    }

    .silver {
        fill: #eef1f5;
    }

    .gold {
        fill: #ffc72e;
    }

    .frame {
        fill: none;
        stroke: #ffc72e;
        stroke-width: 2;
    }

    text {
        font: 700 14px Arial, sans-serif;
        letter-spacing: 1px;
    }
</style>
