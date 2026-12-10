/**
 * Uploads the chosen files one after another, each in pieces of `chunkSize`
 * bytes sent as separate requests, so no request exceeds PHP's upload limits.
 * Once a file is complete, the Livewire component's `addUpload(id, name)` adds
 * it to the files waiting for "Save".
 *
 * The files chosen until everything is sent form one batch, shown as a single
 * progress bar measured in bytes, so a large video moves it steadily. Files
 * that could not be sent are listed apart until dismissed. Cancelling stops
 * the batch: the file being sent is deleted, the waiting ones are dropped,
 * and the files already sent stay.
 *
 * Replace with Livewire's chunked uploads once released (see App\Support\SlideshowUploads).
 */
export function chunkedUploads({ url, chunkSize, messages }) {
    return {
        batch: [],
        failures: [],
        running: false,
        cancelled: false,
        controller: null,

        get uploading() {
            return this.batch.length > 0;
        },

        get current() {
            return (
                this.batch.find((item) => item.status !== "finished") ?? null
            );
        },

        get totalBytes() {
            return this.batch.reduce(
                (total, item) => total + item.file.size,
                0,
            );
        },

        get sentBytes() {
            return this.batch.reduce((total, item) => total + item.sent, 0);
        },

        get progress() {
            return this.totalBytes === 0
                ? 100
                : Math.round((this.sentBytes / this.totalBytes) * 100);
        },

        /**
         * "Uploading file 3 of 7".
         */
        get label() {
            const position =
                this.batch.filter((item) => item.status === "finished").length +
                1;

            return messages.progress
                .replace(":current", Math.min(position, this.batch.length))
                .replace(":total", this.batch.length);
        },

        /**
         * "45 MB of 120 MB" for the whole batch.
         */
        get amount() {
            return messages.amount
                .replace(":sent", formatSize(this.sentBytes))
                .replace(":size", formatSize(this.totalBytes));
        },

        /**
         * The progress in the page's language: "31%" in English, "31 %" in French.
         */
        get percentage() {
            return new Intl.NumberFormat(
                document.documentElement.lang || undefined,
                {
                    style: "percent",
                },
            ).format(this.progress / 100);
        },

        /**
         * "Sending teaser.mp4".
         */
        get description() {
            return messages.sending.replace(":name", this.current?.name ?? "");
        },

        /**
         * Add the files chosen in the file input to the batch, then empty the input.
         */
        choose(event) {
            // Emptying the input below makes Flux's file input dispatch another
            // "change" event, without files: ignore it, or it would loop forever.
            if (event.target.files.length === 0) {
                return;
            }

            for (const file of event.target.files) {
                this.batch.push({
                    id: uuid(),
                    file,
                    name: file.name,
                    sent: 0,
                    status: "waiting",
                });
            }

            // Empty the input, so choosing the same file again is noticed.
            event.target.value = "";

            // Leaving the page now would lose the files being sent.
            this.$wire.hasUnsavedChanges = true;

            this.run();
        },

        async run() {
            if (this.running) {
                return;
            }

            this.running = true;

            let next;

            while (
                !this.cancelled &&
                (next = this.batch.find((item) => item.status === "waiting"))
            ) {
                next.status = "sending";
                this.controller = new AbortController();

                try {
                    await this.send(next, this.controller.signal);
                    await this.$wire.addUpload(next.id, next.name);
                } catch (error) {
                    if (this.cancelled) {
                        await this.discard(next);
                    } else {
                        this.failures.push({
                            id: next.id,
                            message:
                                error.message ||
                                messages.failed.replace(":name", next.name),
                        });
                    }
                }

                // A failed file counts as done for the bar, so it keeps going.
                next.sent = next.file.size;
                next.status = "finished";
            }

            if (this.cancelled) {
                // Only the files already sent are left to save.
                this.$wire.hasUnsavedChanges =
                    this.$wire.pending.length > 0 ||
                    this.$wire.deletions.length > 0;
            }

            this.batch = [];
            this.controller = null;
            this.cancelled = false;
            this.running = false;
        },

        /**
         * Stop the batch: abort the piece being sent and drop the files still waiting.
         */
        cancel() {
            this.cancelled = true;
            this.controller?.abort();
        },

        /**
         * Delete the part of a cancelled file already on the server.
         */
        async discard(item) {
            await fetch(url.replace("__UPLOAD__", item.id), {
                method: "DELETE",
                headers: {
                    Accept: "application/json",
                    "X-CSRF-TOKEN": csrfToken(),
                },
            }).catch(() => {});
        },

        async send(item, signal) {
            const count = Math.max(1, Math.ceil(item.file.size / chunkSize));
            const token = csrfToken();

            for (let index = 0; index < count; index++) {
                const response = await fetch(
                    url.replace("__UPLOAD__", item.id),
                    {
                        method: "POST",
                        signal,
                        headers: {
                            Accept: "application/json",
                            "Content-Type": "application/octet-stream",
                            "X-CSRF-TOKEN": token,
                            "X-Chunk-Index": index,
                            "X-Chunk-Count": count,
                            "X-File-Size": item.file.size,
                            "X-File-Name": encodeURIComponent(item.name),
                        },
                        body: item.file.slice(
                            index * chunkSize,
                            (index + 1) * chunkSize,
                        ),
                    },
                );

                if (!response.ok) {
                    const body = await response.json().catch(() => ({}));

                    throw new Error(
                        body.message ||
                            messages.failed.replace(":name", item.name),
                    );
                }

                item.sent = Math.min(item.file.size, (index + 1) * chunkSize);
            }
        },

        dismiss(failure) {
            this.failures.splice(this.failures.indexOf(failure), 1);
        },
    };
}

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]').content;
}

/**
 * Format a number of bytes for people, like App\Models\Slide::formatSize().
 */
function formatSize(bytes) {
    const units = ["B", "KB", "MB", "GB"];
    let size = bytes;
    let unit = 0;

    while (size >= 1024 && unit < units.length - 1) {
        size /= 1024;
        unit++;
    }

    return `${unit === 0 ? size : Math.round(size * 10) / 10} ${units[unit]}`;
}

/**
 * A random UUID (v4), also outside secure contexts where crypto.randomUUID() is missing.
 */
function uuid() {
    if (window.crypto.randomUUID) {
        return window.crypto.randomUUID();
    }

    const bytes = window.crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;

    const hex = [...bytes]
        .map((byte) => byte.toString(16).padStart(2, "0"))
        .join("");

    return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
}
