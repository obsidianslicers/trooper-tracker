<script lang="ts">
    interface Props {
        /** How long the blade is, 0 to 1. */
        length: number;
        color?: 'blue' | 'green' | 'red' | 'purple' | 'yellow';
        /** Seconds before it ignites. */
        delay?: number;
        vertical?: boolean;
    }

    let { length, color = 'blue', delay = 0, vertical = false }: Props = $props();
</script>

<div class="saber saber-{color}"
     class:vertical
     style:--length={Math.max(length, 0.04)}
     style:--delay="{delay}s"
     aria-hidden="true">
    <span class="hilt"></span>
    <span class="blade"></span>
</div>

<style>
    .saber {
        --glow: #3fa9ff;
        display: flex;
        align-items: center;
        width: 100%;
        height: 0.9rem;
    }

    .saber-green { --glow: #45ff6a; }
    .saber-red { --glow: #ff3b3b; }
    .saber-purple { --glow: #b45cff; }
    .saber-yellow { --glow: #ffd23f; }

    .hilt {
        flex: none;
        width: 1.6rem;
        height: 0.7rem;
        border-radius: 2px;
        background: repeating-linear-gradient(90deg, #9aa3ad 0 3px, #3b4148 3px 5px);
    }

    .blade {
        height: 0.45rem;
        width: calc((100% - 1.6rem) * var(--length));
        border-radius: 0 0.4rem 0.4rem 0;
        background: #fff;
        box-shadow: 0 0 4px #fff, 0 0 10px var(--glow), 0 0 22px var(--glow);
        transform-origin: left center;
        animation: ignite 0.7s cubic-bezier(0.2, 0.9, 0.3, 1.2) var(--delay) both,
            hum 1.8s ease-in-out calc(var(--delay) + 0.7s) infinite;
    }

    .vertical {
        flex-direction: column-reverse;
        width: 0.9rem;
        height: 100%;
    }

    .vertical .hilt {
        width: 0.7rem;
        height: 1.2rem;
        background: repeating-linear-gradient(0deg, #9aa3ad 0 3px, #3b4148 3px 5px);
    }

    .vertical .blade {
        width: 0.45rem;
        height: calc((100% - 1.2rem) * var(--length));
        border-radius: 0.4rem 0.4rem 0 0;
        transform-origin: center bottom;
        animation-name: ignite-up, hum;
    }

    @keyframes ignite {
        from { transform: scaleX(0); }
        to { transform: scaleX(1); }
    }

    @keyframes ignite-up {
        from { transform: scaleY(0); }
        to { transform: scaleY(1); }
    }

    @keyframes hum {
        0%, 100% { filter: brightness(1); }
        50% { filter: brightness(1.25); }
    }

    @media (prefers-reduced-motion: reduce) {
        .blade { animation: none; }
    }
</style>
