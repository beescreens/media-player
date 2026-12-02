import { chunkedUploads } from "./chunked-uploads";
import { slideshowPlayer } from "./slideshow-player";
import { unsavedChanges } from "./unsaved-changes";

document.addEventListener("alpine:init", () => {
    window.Alpine.data("chunkedUploads", chunkedUploads);
    window.Alpine.data("slideshowPlayer", slideshowPlayer);
    window.Alpine.data("unsavedChanges", unsavedChanges);
});
