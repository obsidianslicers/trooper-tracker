import { describe, expect, it, vi } from 'vitest';
import { Soundtrack } from '../../resources/svelte/models/Soundtrack';

function fakeContext() {
    const param = () => ({
        value: 0, setValueAtTime: vi.fn(), linearRampToValueAtTime: vi.fn(), exponentialRampToValueAtTime: vi.fn(),
    });
    const node = () => ({
        connect: vi.fn((next) => next), start: vi.fn(), stop: vi.fn(), type: '', buffer: null,
        gain: param(), frequency: param(), detune: param(), Q: param(),
    });

    return {
        currentTime: 0,
        sampleRate: 8000,
        destination: {},
        createGain: vi.fn(node),
        createOscillator: vi.fn(node),
        createBiquadFilter: vi.fn(node),
        createBufferSource: vi.fn(node),
        createBuffer: vi.fn(() => ({ getChannelData: () => new Float32Array(10) })),
        close: vi.fn(() => Promise.resolve()),
    };
}

function fakeAudio() {
    return { loop: false, volume: 1, play: vi.fn(() => Promise.resolve()), pause: vi.fn() };
}

describe('Soundtrack', () => {
    it('loops the Galactic Fanfare, opening with a saber and a jump to lightspeed', () => {
        const context = fakeContext();
        const audio = fakeAudio();
        const createAudio = vi.fn(() => audio as unknown as HTMLAudioElement);
        const sound = new Soundtrack(null, () => context as unknown as AudioContext, createAudio);

        sound.start(true);

        expect(createAudio.mock.calls[0][0]).toMatch(/galactic-fanfare.*\.mp3/);
        expect(audio.play).toHaveBeenCalled();
        expect(audio.loop).toBe(true);
        expect(sound.is_playing).toBe(true);
        expect(context.createBufferSource).toHaveBeenCalled();

        sound.stop();
        expect(audio.pause).toHaveBeenCalled();
        expect(context.close).toHaveBeenCalled();
        expect(sound.is_playing).toBe(false);
    });

    it("plays the garrison's own music instead, with the same effects", () => {
        const context = fakeContext();
        const createAudio = vi.fn(() => fakeAudio() as unknown as HTMLAudioElement);
        const sound = new Soundtrack('https://example.test/theme.mp3', () => context as unknown as AudioContext, createAudio);

        sound.start(false);
        sound.whoosh();
        sound.chimes();

        expect(createAudio).toHaveBeenCalledWith('https://example.test/theme.mp3');
        expect(context.createOscillator.mock.calls.length).toBeGreaterThan(8);
    });

    it('still plays the music where the browser has no Web Audio', () => {
        const audio = fakeAudio();
        const sound = new Soundtrack(null, () => null, () => audio as unknown as HTMLAudioElement);

        sound.start(true);
        sound.whoosh();

        expect(audio.play).toHaveBeenCalled();
        expect(sound.is_playing).toBe(true);
    });
});
