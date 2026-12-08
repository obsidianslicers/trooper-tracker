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

/** A deep kick: a sine that drops in pitch, like a blast door slamming. */
export function kick(context: BaseAudioContext, out: AudioNode, at: number): void {
    const body = tone(context, 'sine', 160, at, 0.5);
    body.frequency.exponentialRampToValueAtTime(38, at + 0.35);
    body.connect(envelope(context, at, 0.9, 0.003, 0.45)).connect(out);
}

/** A snare with a metallic crack. */
export function snare(context: BaseAudioContext, out: AudioNode, at: number): void {
    const filter = context.createBiquadFilter();
    filter.type = 'highpass';
    filter.frequency.value = 1400;
    noise(context, at, 0.25).connect(filter).connect(envelope(context, at, 0.45, 0.002, 0.22)).connect(out);
    tone(context, 'triangle', 220, at, 0.12).connect(envelope(context, at, 0.25, 0.002, 0.1)).connect(out);
}

export function hat(context: BaseAudioContext, out: AudioNode, at: number, is_open = false): void {
    const filter = context.createBiquadFilter();
    filter.type = 'highpass';
    filter.frequency.value = 8000;
    const length = is_open ? 0.25 : 0.05;
    noise(context, at, length).connect(filter).connect(envelope(context, at, 0.08, 0.001, length)).connect(out);
}

/** A driving, growling bass note. */
export function bass(
    context: BaseAudioContext,
    out: AudioNode,
    frequency: number,
    at: number,
    length: number,
): void {
    const filter = context.createBiquadFilter();
    filter.type = 'lowpass';
    filter.Q.value = 6;
    filter.frequency.setValueAtTime(1100, at);
    filter.frequency.exponentialRampToValueAtTime(180, at + length);
    const gain = envelope(context, at, 0.32, 0.005, length);
    filter.connect(gain).connect(out);
    tone(context, 'sawtooth', frequency, at, length + 0.05).connect(filter);
    tone(context, 'square', frequency / 2, at, length + 0.05).connect(filter);
}

/** A bright, plucky synth note for the arpeggios. */
export function pluck(
    context: BaseAudioContext,
    out: AudioNode,
    frequency: number,
    at: number,
    brightness: number,
): void {
    const filter = context.createBiquadFilter();
    filter.type = 'lowpass';
    filter.Q.value = 8;
    filter.frequency.setValueAtTime(600 + brightness * 5000, at);
    filter.frequency.exponentialRampToValueAtTime(400, at + 0.18);
    filter.connect(envelope(context, at, 0.13, 0.003, 0.2)).connect(out);
    tone(context, 'sawtooth', frequency, at, 0.22, -6).connect(filter);
    tone(context, 'square', frequency, at, 0.22, 6).connect(filter);
}

/** A held brass chord for the heroic moments. */
export function brass(
    context: BaseAudioContext,
    out: AudioNode,
    frequencies: number[],
    at: number,
    length: number,
    peak = 0.1,
): void {
    const filter = context.createBiquadFilter();
    filter.type = 'lowpass';
    filter.frequency.setValueAtTime(400, at);
    filter.frequency.linearRampToValueAtTime(2600, at + 0.08);
    filter.frequency.linearRampToValueAtTime(1300, at + length);
    filter.connect(envelope(context, at, peak, 0.04, length + 0.25)).connect(out);

    for (const frequency of frequencies) {
        for (const detune of [-8, 8]) {
            tone(context, 'sawtooth', frequency, at, length + 0.3, detune).connect(filter);
        }
    }
}

/** A blaster bolt: a tone that dives from a shriek to nothing. */
export function laser(context: BaseAudioContext, out: AudioNode, at: number, pitch = 1): void {
    const bolt = tone(context, 'sawtooth', 2400 * pitch, at, 0.3);
    bolt.frequency.exponentialRampToValueAtTime(120 * pitch, at + 0.28);
    const filter = context.createBiquadFilter();
    filter.type = 'bandpass';
    filter.Q.value = 2;
    filter.frequency.setValueAtTime(3000 * pitch, at);
    filter.frequency.exponentialRampToValueAtTime(300, at + 0.28);
    bolt.connect(filter).connect(envelope(context, at, 0.22, 0.002, 0.3)).connect(out);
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

    kick(context, out, at + length * 0.68);
}
