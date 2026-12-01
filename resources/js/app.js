import { slideshowPlayer } from "./slideshow-player";

document.addEventListener("alpine:init", () => {
    window.Alpine.data("slideshowPlayer", slideshowPlayer);
});
