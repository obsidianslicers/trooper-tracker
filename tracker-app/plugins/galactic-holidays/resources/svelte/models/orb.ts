const PICTURE = 64;

let picture: HTMLCanvasElement | null = null;

/** A warm glowing orb, `radius` across its bright middle. Its light is drawn once and stamped. */
export function drawOrb(context: CanvasRenderingContext2D, x: number, y: number, radius: number, strength = 1): void {
    if (strength <= 0) {
        return;
    }

    picture ??= paintOrb();
    context.globalAlpha = Math.min(1, strength);
    context.drawImage(picture, x - radius * 5, y - radius * 5, radius * 10, radius * 10);
    context.globalAlpha = 1;
}

function paintOrb(): HTMLCanvasElement {
    const canvas = document.createElement('canvas');
    canvas.width = PICTURE * 2;
    canvas.height = PICTURE * 2;
    const context = canvas.getContext('2d');

    if (context) {
        const light = context.createRadialGradient(PICTURE, PICTURE, 0, PICTURE, PICTURE, PICTURE);
        light.addColorStop(0, 'rgba(255, 252, 238, 1)');
        light.addColorStop(0.17, 'rgba(255, 238, 190, 1)');
        light.addColorStop(0.24, 'rgba(255, 196, 110, 0.5)');
        light.addColorStop(0.5, 'rgba(255, 150, 70, 0.14)');
        light.addColorStop(1, 'rgba(255, 120, 50, 0)');
        context.fillStyle = light;
        context.fillRect(0, 0, PICTURE * 2, PICTURE * 2);
    }

    return canvas;
}
