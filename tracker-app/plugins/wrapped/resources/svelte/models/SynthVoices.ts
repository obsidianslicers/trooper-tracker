/**
 * The instruments of the built-in soundtrack. Each one plays a single note at a given time into
 * `out`, so the score can schedule them ahead.
 */

/** A gain that rises to `peak` over `attack` seconds and dies away by `length`. */
export function envelope(
    context: BaseAudioContext,
    at: number,
    peak: number,
    attack: number,
    length: number,
): GainNode {
    const gain = context.createGain();
    gain.gain.setValueAtTime(0.0001, at);
    gain.gain.exponentialRampToValueAtTime(peak, at + attack);
    gain.gain.exponentialRampToValueAtTime(0.0001, at + length);

    return gain;
}

const noise_buffers = new WeakMap<BaseAudioContext, AudioBuffer>();

/** Two seconds of white noise, made once per context. */
function noiseBuffer(context: BaseAudioContext): AudioBuffer {
    let buffer = noise_buffers.get(context);

    if (!buffer) {
        buffer = context.createBuffer(1, context.sampleRate * 2, context.sampleRate);
        const data = buffer.getChannelData(0);

        for (let i = 0; i < data.length; i++) {
            data[i] = Math.random() * 2 - 1;
        }

        noise_buffers.set(context, buffer);
    }

    return buffer;
}

function noise(context: BaseAudioContext, at: number, length: number): AudioBufferSourceNode {
    const source = context.createBufferSource();
    source.buffer = noiseBuffer(context);
    source.start(at);
    source.stop(at + length);

    return source;
}

function tone(
    context: BaseAudioContext,
    type: OscillatorType,
    frequency: number,
    at: number,
    length: number,
    detune = 0,
): OscillatorNode {
    const oscillator = context.createOscillator();
    oscillator.type = type;
    oscillator.frequency.setValueAtTime(frequency, at);
    oscillator.detune.value = detune;
    oscillator.start(at);
    oscillator.stop(at + length);

    return oscillator;
}

/** A timpani hit: a tuned drum that booms and fades, with a soft mallet thump. */
export function timpani(
    context: BaseAudioContext,
    out: AudioNode,
    frequency: number,
    at: number,
    peak = 0.7,
): void {
    const drum = tone(context, 'sine', frequency * 1.5, at, 1.4);
    drum.frequency.exponentialRampToValueAtTime(frequency, at + 0.08);
    drum.connect(envelope(context, at, peak, 0.004, 1.3)).connect(out);
    const thump = context.createBiquadFilter();
    thump.type = 'lowpass';
    thump.frequency.value = 400;
    noise(context, at, 0.15).connect(thump).connect(envelope(context, at, peak * 0.5, 0.002, 0.12)).connect(out);
}

/** The jump to lightspeed: a rising roar of engines, a sweep and a boom as the stars stretch. */
export function hyperspace(context: BaseAudioContext, out: AudioNode, at: number, length = 1): void {
    const band = context.createBiquadFilter();
    band.type = 'bandpass';
    band.Q.value = 1.4;
    band.frequency.setValueAtTime(140, at);
    band.frequency.exponentialRampToValueAtTime(4200, at + length * 0.7);
    noise(context, at, length).connect(band).connect(envelope(context, at, 0.5, length * 0.6, length)).connect(out);

    const sweep = tone(context, 'sawtooth', 55, at, length);
    sweep.frequency.exponentialRampToValueAtTime(880, at + length * 0.75);
    const low = context.createBiquadFilter();
    low.type = 'lowpass';
    low.frequency.value = 1800;
    sweep.connect(low).connect(envelope(context, at, 0.18, length * 0.6, length)).connect(out);

    timpani(context, out, 55, at + length * 0.68, 0.9);
}

/** A lightsaber swing: the blade's hum bends and swells as it cuts the air. */
export function saber(context: BaseAudioContext, out: AudioNode, at: number, length = 0.6): void {
    const hum = tone(context, 'sawtooth', 92, at, length);
    hum.frequency.linearRampToValueAtTime(130, at + length * 0.4);
    hum.frequency.linearRampToValueAtTime(86, at + length);
    const body = context.createBiquadFilter();
    body.type = 'lowpass';
    body.Q.value = 4;
    body.frequency.setValueAtTime(300, at);
    body.frequency.linearRampToValueAtTime(1400, at + length * 0.4);
    body.frequency.linearRampToValueAtTime(400, at + length);
    hum.connect(body).connect(envelope(context, at, 0.35, length * 0.35, length)).connect(out);
    const buzz = tone(context, 'square', 46, at, length);
    buzz.connect(envelope(context, at, 0.05, length * 0.35, length)).connect(out);
}

/** A lightsaber igniting: a crackling snap, then the blade's steady hum. */
export function ignite(context: BaseAudioContext, out: AudioNode, at: number): void {
    const crackle = context.createBiquadFilter();
    crackle.type = 'highpass';
    crackle.frequency.value = 2500;
    noise(context, at, 0.3).connect(crackle).connect(envelope(context, at, 0.3, 0.005, 0.28)).connect(out);
    saber(context, out, at + 0.05, 1.4);
}

/** A little astromech droid, chirping and whistling. */
export function droid(context: BaseAudioContext, out: AudioNode, at: number): void {
    const notes: Array<[number, number, number]> = [
        [1800, 2600, 0.08], [2600, 1500, 0.07], [1200, 3200, 0.12], [3000, 2200, 0.06], [2200, 2900, 0.1],
    ];
    let when = at;

    for (const [from, to, length] of notes) {
        const chirp = tone(context, 'sine', from, when, length + 0.02);
        chirp.frequency.exponentialRampToValueAtTime(to, when + length);
        chirp.connect(envelope(context, when, 0.12, 0.005, length + 0.02)).connect(out);
        when += length + 0.035;
    }
}
