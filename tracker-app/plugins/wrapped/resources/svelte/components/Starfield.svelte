<script lang="ts">
    import { onMount } from 'svelte';

    interface Props {
        /** Changes on every slide change: the stars stretch into a short hyperspace jump. */
        jump: number;
    }

    let { jump }: Props = $props();

    const STARS = 260;
    const JUMP_MS = 900;

    let canvas: HTMLCanvasElement | undefined = $state();
    let jumped_at = -Infinity;

    interface Star {
        x: number;
        y: number;
        z: number;
    }

    $effect(() => {
        void jump;
        jumped_at = performance.now();
    });

    function seed(): Star {
        return { x: Math.random() * 2 - 1, y: Math.random() * 2 - 1, z: Math.random() };
    }

    onMount(() => {
        const context = canvas?.getContext('2d');

        if (!canvas || !context) {
            return;
        }

        const still = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
        const stars = Array.from({ length: STARS }, seed);
        let frame = 0;
        let last = performance.now();

        const draw = (now: number): void => {
            const { width, height } = resize(canvas!);
            const jumping = still ? 0 : Math.max(0, 1 - (now - jumped_at) / JUMP_MS);
            const speed = still ? 0 : (0.00006 + jumping * 0.0016) * (now - last);
            last = now;

            context.fillStyle = `rgba(2, 4, 12, ${0.35 + (1 - jumping) * 0.65})`;
            context.fillRect(0, 0, width, height);

            for (const star of stars) {
                const previous = star.z;
                star.z -= speed;

                if (star.z <= 0.02) {
                    Object.assign(star, seed(), { z: 1 });
                    continue;
                }

                line(context, star, previous, width, height, jumping);
            }

            frame = requestAnimationFrame(draw);
        };

        frame = requestAnimationFrame(draw);

        return () => cancelAnimationFrame(frame);
    });

    function resize(element: HTMLCanvasElement): { width: number; height: number } {
        const width = element.clientWidth;
        const height = element.clientHeight;

        if (element.width !== width || element.height !== height) {
            element.width = width;
            element.height = height;
        }

        return { width, height };
    }

    function line(context: CanvasRenderingContext2D, star: Star, previous: number, width: number, height: number, jumping: number): void {
        const cx = width / 2;
        const cy = height / 2;
        const scale = Math.max(width, height) * 0.5;
        const x = cx + (star.x / star.z) * scale;
        const y = cy + (star.y / star.z) * scale;
        const tail = Math.min(previous + jumping * 0.25, 1);
        const px = cx + (star.x / tail) * scale;
        const py = cy + (star.y / tail) * scale;
        const glow = 1 - star.z;

        context.strokeStyle = jumping > 0.05 ? `rgba(190, 220, 255, ${glow})` : `rgba(255, 255, 255, ${glow})`;
        context.lineWidth = Math.max(glow * 2.2, 0.6);
        context.beginPath();
        context.moveTo(px, py);
        context.lineTo(x, y);
        context.stroke();
    }
</script>

<canvas bind:this={canvas}
        class="starfield"
        aria-hidden="true"></canvas>

<style>
    .starfield {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        background: radial-gradient(ellipse at center, #0b1630 0%, #02040c 70%);
    }
</style>
