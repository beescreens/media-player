/**
 * Plays a slideshow full screen, in a loop.
 *
 * Every slide is an absolutely positioned layer; only the current one is
 * visible. The current, previous and next slides have their file loaded, so the
 * next slide is ready before its turn and transitions never show a black frame.
 *
 * A slide's duration is in seconds; null plays a video until it ends. A video
 * shorter than its duration loops until the duration is over.
 *
 * Keys: → / Page Down / N next, ← / Page Up / P previous (presentation clickers
 * send Page Up / Page Down), Space / K pause, F full screen, Home / End first /
 * last, ? / H the list of shortcuts. Going to a slide by hand restarts its
 * duration; while paused, it shows the slide and stays paused.
 */
export function slideshowPlayer({ slides, transition }) {
    return {
        slides,
        transition,
        current: 0,
        // The slide shown before the current one; it leaves the screen during the transition.
        lastIndex: null,
        paused: false,
        helpVisible: false,
        controlsVisible: true,
        timer: null,
        timerStartedAt: null,
        remaining: null,
        controlsTimer: null,

        init() {
            if (this.slides.length === 0) {
                return;
            }

            this.$nextTick(() => this.show(0));
            this.revealControls();
        },

        /**
         * Whether the slide's file should be loaded: the current, previous and next slides.
         */
        isLoaded(index) {
            const count = this.slides.length;

            return [
                this.current,
                this.lastIndex,
                (this.current + 1) % count,
            ].includes(index);
        },

        /**
         * The classes placing a slide for the transition: shown, gone out, or waiting to come in.
         */
        classesFor(index) {
            const isCurrent = index === this.current;

            if (this.transition === "slide") {
                const position = isCurrent
                    ? "translate-x-0"
                    : index === this.lastIndex
                      ? "-translate-x-full"
                      : "translate-x-full";
                const animated =
                    isCurrent || index === this.lastIndex
                        ? "transition-transform duration-700 ease-in-out"
                        : "";

                return `${position} ${animated}`;
            }

            if (this.transition === "fade") {
                return isCurrent
                    ? "opacity-100 transition-opacity duration-700"
                    : "opacity-0 transition-opacity duration-700";
            }

            return isCurrent ? "opacity-100" : "opacity-0";
        },

        videoAt(index) {
            return this.$root.querySelector(
                `[data-slide-index="${index}"] video`,
            );
        },

        show(index) {
            clearTimeout(this.timer);

            if (index !== this.current) {
                this.lastIndex = this.current;
            }

            this.current = index;

            const slide = this.slides[index];
            const video = slide.type === "video" ? this.videoAt(index) : null;

            if (video) {
                video.currentTime = 0;
                video.loop = slide.duration !== null;
                video.onended =
                    slide.duration === null ? () => this.next() : null;
                video.play().catch(() => {});
            }

            // Stop the previous video once it has left the screen.
            const previousVideo =
                this.lastIndex !== null && this.lastIndex !== index
                    ? this.videoAt(this.lastIndex)
                    : null;
            setTimeout(() => previousVideo?.pause(), 800);

            if (slide.duration !== null) {
                this.startTimer(slide.duration * 1000);
            }

            if (this.paused) {
                clearTimeout(this.timer);
                this.remaining =
                    slide.duration === null ? null : slide.duration * 1000;
                video?.pause();
            }
        },

        next() {
            this.show((this.current + 1) % this.slides.length);
        },

        previous() {
            this.show(
                (this.current - 1 + this.slides.length) % this.slides.length,
            );
        },

        first() {
            this.show(0);
        },

        last() {
            this.show(this.slides.length - 1);
        },

        /**
         * Handle the keyboard shortcuts.
         */
        onKey(event) {
            if (event.ctrlKey || event.metaKey || event.altKey) {
                return;
            }

            const actions = {
                ArrowRight: () => this.next(),
                PageDown: () => this.next(),
                n: () => this.next(),
                ArrowLeft: () => this.previous(),
                PageUp: () => this.previous(),
                p: () => this.previous(),
                " ": () => this.togglePause(),
                k: () => this.togglePause(),
                f: () => this.toggleFullscreen(),
                Home: () => this.first(),
                End: () => this.last(),
                "?": () => (this.helpVisible = !this.helpVisible),
                h: () => (this.helpVisible = !this.helpVisible),
                Escape: () => (this.helpVisible = false),
            };

            const key =
                event.key.length === 1 ? event.key.toLowerCase() : event.key;
            const worksWithoutSlides = ["?", "h", "Escape", "f"].includes(key);

            if (
                !actions[key] ||
                (this.slides.length === 0 && !worksWithoutSlides)
            ) {
                return;
            }

            event.preventDefault();
            actions[key]();
            this.revealControls();
        },

        startTimer(milliseconds) {
            this.remaining = milliseconds;
            this.timerStartedAt = Date.now();
            this.timer = setTimeout(() => this.next(), milliseconds);
        },

        togglePause() {
            const slide = this.slides[this.current];
            const video =
                slide?.type === "video" ? this.videoAt(this.current) : null;

            this.paused = !this.paused;

            if (this.paused) {
                clearTimeout(this.timer);
                this.remaining =
                    slide.duration === null
                        ? null
                        : this.remaining - (Date.now() - this.timerStartedAt);
                video?.pause();

                return;
            }

            video?.play().catch(() => {});

            if (slide.duration !== null) {
                this.startTimer(
                    Math.max(this.remaining ?? slide.duration * 1000, 0),
                );
            }
        },

        toggleFullscreen() {
            if (document.fullscreenElement) {
                document.exitFullscreen();
            } else {
                this.$root.requestFullscreen?.();
            }
        },

        /**
         * Show the controls for a few seconds after the pointer moves.
         */
        revealControls() {
            this.controlsVisible = true;
            clearTimeout(this.controlsTimer);
            this.controlsTimer = setTimeout(
                () => (this.controlsVisible = false),
                3000,
            );
        },
    };
}
