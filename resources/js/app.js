import '../css/app.css';
import './bootstrap';

import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: '#1565C0',
    },
});

// ── Smooth page transition ─────────────────────────────────────────────
let navTimer = null;

router.on('start', () => {
    clearTimeout(navTimer);
    const el = document.getElementById('app');
    if (!el) return;
    el.removeAttribute('data-entering');
    el.setAttribute('data-leaving', '');
});

router.on('navigate', () => {
    clearTimeout(navTimer);
    const el = document.getElementById('app');
    if (!el) return;
    el.removeAttribute('data-leaving');
    // Force reflow so the animation replays from scratch
    void el.offsetWidth;
    el.setAttribute('data-entering', '');
    navTimer = setTimeout(() => el.removeAttribute('data-entering'), 420);
});
