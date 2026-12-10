/**
 * How long a slide stays on screen once the next one is shown, in milliseconds:
 * a little more than the transitions (duration-700).
 */
const LEAVING_TIME = 800;

/**
 * Plays a slideshow full screen, in a loop.
 *
 * Every slide is an absolutely positioned layer; only the current one is
 * visible. The current, previous and next slides have their file loaded, so the
 * next slide is ready before its turn and transitions never show a black frame.
 * When fading, the previous slide stays opaque underneath while the current one
 * fades in over it, so the picture never dims.
 *
 * A slide's duration is in seconds; null plays a video until it ends. A video
 * shorter than its duration loops until the duration is over.
 *
 * With `shuffle`, every pass plays the slides in a new random order; the keys
 * and buttons move through the order of the current pass.
 *
 * Keys: → / Page Down / N next, ← / Page Up / P previous (presentation clickers
 * send Page Up / Page Down), Space / K pause, F full screen, Home / End first /
 * last, ? / H the list of shortcuts. Going to a slide by hand restarts its
 * duration; while paused, it shows the slide and stays paused.
 */
export function slideshowPlayer({ slides, transition, shuffle }) {
    return {
        slides,
        transition,
        shuffle,
        // The order of the current pass (indexes of slides), the position in it, and the next pass's order.
        sequence: [],
        position: 0,
        upcoming: [],
        current: 0,
        // The slide shown before the current one; it leaves the screen during the transition.
        lastIndex: null,
        // The same slide, only until the transition is over.
        leavingIndex: null,
        leavingTimer: null,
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

            this.sequence = this.order();
            this.upcoming = this.order(this.sequence.at(-1));
            // Set before the slides are rendered, so a shuffled slideshow doesn't start by showing the first slide.
            this.current = this.sequence[0];
            this.$nextTick(() => this.show(this.current));
            this.revealControls();
        },

        /**
         * The order of a pass: the slides as arranged, or shuffled. A shuffled
         * pass never starts with `avoid`, the last slide of the previous pass,
         * so no slide is shown twice in a row.
         */
        order(avoid = null) {
            const indexes = this.slides.map((slide, index) => index);

            if (!this.shuffle) {
                return indexes;
            }

            for (let i = indexes.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [indexes[i], indexes[j]] = [indexes[j], indexes[i]];
            }

            if (indexes.length > 1 && indexes[0] === avoid) {
                const j = 1 + Math.floor(Math.random() * (indexes.length - 1));
                [indexes[0], indexes[j]] = [indexes[j], indexes[0]];
            }

            return indexes;
        },

        /**
         * The slide coming after the current one, from the next pass at the end of this one.
         */
        nextIndex() {
            return this.position < this.sequence.length - 1
                ? this.sequence[this.position + 1]
                : this.upcoming[0];
        },

        /**
         * Whether the slide's file should be loaded: the current, previous and next slides.
         */
        isLoaded(index) {
            return [this.current, this.lastIndex, this.nextIndex()].includes(
                index,
            );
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
                if (isCurrent) {
                    return "z-10 opacity-100 transition-opacity duration-700";
                }

                return index === this.leavingIndex
                    ? "opacity-100"
                    : "opacity-0";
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
                this.leavingIndex = this.current;
                clearTimeout(this.leavingTimer);
                this.leavingTimer = setTimeout(
                    () => (this.leavingIndex = null),
                    LEAVING_TIME,
                );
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
            setTimeout(() => previousVideo?.pause(), LEAVING_TIME);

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

        /**
         * Go to the next slide; after the last one, start a new pass (reshuffled when shuffling).
         */
        next() {
            if (this.position < this.sequence.length - 1) {
                this.position++;
            } else {
                this.sequence = this.upcoming;
                this.upcoming = this.order(this.sequence.at(-1));
                this.position = 0;
            }

            this.show(this.sequence[this.position]);
        },

        /**
         * Go back to the previous slide of the pass, or to its last one from the first.
         */
        previous() {
            this.position =
                (this.position - 1 + this.sequence.length) %
                this.sequence.length;
            this.show(this.sequence[this.position]);
        },

        first() {
            this.position = 0;
            this.show(this.sequence[0]);
        },

        last() {
            this.position = this.sequence.length - 1;
            this.show(this.sequence[this.position]);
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
