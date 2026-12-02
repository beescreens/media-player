/**
 * Warns before leaving a page with unsaved changes: the browser's own warning
 * when closing or reloading the tab, a confirmation for links followed with
 * wire:navigate.
 *
 * The page has unsaved changes when its component's `hasUnsavedChanges`
 * property is true (changes kept on the server, like uploaded files waiting to
 * be saved), or when a field was edited in the browser since the last save:
 * call `edited()` on input and `saved()` once saved.
 */
export function unsavedChanges(message) {
    return {
        fieldsEdited: false,

        init() {
            this.onBeforeUnload = (event) => {
                if (this.isDirty()) {
                    event.preventDefault();
                    event.returnValue = "";
                }
            };

            this.onNavigate = (event) => {
                if (this.isDirty() && !window.confirm(message)) {
                    event.preventDefault();
                }
            };

            window.addEventListener("beforeunload", this.onBeforeUnload);
            document.addEventListener("livewire:navigate", this.onNavigate);
        },

        destroy() {
            window.removeEventListener("beforeunload", this.onBeforeUnload);
            document.removeEventListener("livewire:navigate", this.onNavigate);
        },

        isDirty() {
            return this.fieldsEdited || Boolean(this.$wire.hasUnsavedChanges);
        },

        edited() {
            this.fieldsEdited = true;
        },

        saved() {
            this.fieldsEdited = false;
        },
    };
}
