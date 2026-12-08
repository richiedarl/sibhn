import './bootstrap';
import Alpine from 'alpinejs';
import { registerTypewriter } from './motion/typewriter';
import { initScrollMotion } from './motion/scrollReveal';
import { registerBlogBlockEditor } from './editor/blockEditor';
import { registerFieldGallery } from './gallery/fieldGallery';

registerTypewriter(Alpine);
registerBlogBlockEditor(Alpine);
registerFieldGallery(Alpine);

window.Alpine = Alpine;
Alpine.start();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initScrollMotion, { once: true });
} else {
    initScrollMotion();
}
