/**
 * Lightweight, accessible typewriter controller for Alpine.js.
 *
 * Keeps a static fallback phrase visible in the DOM when JavaScript is disabled
 * or when the user prefers reduced motion. Supports pausing/resuming at any time.
 */
export function registerTypewriter(Alpine) {
    Alpine.data('sibhnTypewriter', (phrases = [], initialPhrase = '') => ({
        phrases: Array.isArray(phrases) && phrases.length > 0 ? phrases : [initialPhrase],
        displayText: initialPhrase || (phrases[0] ?? ''),
        phraseIndex: 0,
        isDeleting: false,
        isPaused: false,
        prefersReducedMotion: false,
        timerId: null,
        motionQuery: null,
        motionListener: null,

        init() {
            this.motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
            this.prefersReducedMotion = this.motionQuery.matches;

            this.motionListener = (event) => {
                this.prefersReducedMotion = event.matches;
                if (this.prefersReducedMotion) {
                    this.stop();
                    this.displayText = this.phrases[0] ?? this.displayText;
                } else if (!this.isPaused) {
                    this.scheduleNext(900);
                }
            };

            this.motionQuery.addEventListener('change', this.motionListener);

            if (this.prefersReducedMotion || this.phrases.length === 0) {
                this.displayText = this.phrases[0] ?? this.displayText;
                return;
            }

            // Start cleanly after the initial phrase has been readable for a moment.
            this.isDeleting = true;
            this.scheduleNext(2400);
        },

        destroy() {
            this.stop();
            if (this.motionQuery && this.motionListener) {
                this.motionQuery.removeEventListener('change', this.motionListener);
            }
        },

        togglePause() {
            this.isPaused = !this.isPaused;
            if (this.isPaused) {
                this.stop();
            } else if (!this.prefersReducedMotion) {
                this.scheduleNext(350);
            }
        },

        stop() {
            if (this.timerId !== null) {
                window.clearTimeout(this.timerId);
                this.timerId = null;
            }
        },

        scheduleNext(delayMs) {
            this.stop();
            if (this.isPaused || this.prefersReducedMotion) {
                return;
            }
            this.timerId = window.setTimeout(() => this.tick(), delayMs);
        },

        tick() {
            if (this.isPaused || this.prefersReducedMotion) {
                return;
            }

            const target = this.phrases[this.phraseIndex] ?? '';

            if (this.isDeleting) {
                const nextLength = Math.max(0, this.displayText.length - 1);
                this.displayText = target.slice(0, nextLength);

                if (nextLength === 0) {
                    this.isDeleting = false;
                    this.phraseIndex = (this.phraseIndex + 1) % this.phrases.length;
                    this.scheduleNext(320);
                    return;
                }

                this.scheduleNext(26);
                return;
            }

            const nextLength = Math.min(target.length, this.displayText.length + 1);
            this.displayText = target.slice(0, nextLength);

            if (nextLength === target.length) {
                this.isDeleting = true;
                this.scheduleNext(2600);
                return;
            }

            this.scheduleNext(48);
        },
    }));
}
