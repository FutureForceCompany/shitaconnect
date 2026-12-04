let context: AudioContext | null = null;

/**
 * Short two-note chime for an incoming message. Browsers only allow sound
 * once the member has interacted with the page; before that it stays silent.
 */
export function beep(): void {
    try {
        context ??= new AudioContext();

        if (context.state === 'suspended') {
            void context.resume();
        }

        const start = context.currentTime;

        [880, 1175].forEach((frequency, index) => {
            const oscillator = context!.createOscillator();
            const gain = context!.createGain();
            const at = start + index * 0.13;

            oscillator.type = 'sine';
            oscillator.frequency.value = frequency;
            gain.gain.setValueAtTime(0.0001, at);
            gain.gain.exponentialRampToValueAtTime(0.18, at + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, at + 0.22);
            oscillator.connect(gain).connect(context!.destination);
            oscillator.start(at);
            oscillator.stop(at + 0.25);
        });
    } catch {
        // No audio on this device.
    }
}
