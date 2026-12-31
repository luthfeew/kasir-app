import { createInertiaApp } from '@inertiajs/svelte';
import { mount } from 'svelte';

const pages = import.meta.glob('./Pages/**/*.svelte', { eager: true });

createInertiaApp({
    resolve: (name) => {
        const page = pages[`./Pages/${name}.svelte`];

        if (!page) {
            throw new Error(`Halaman Inertia tidak ditemukan: ${name}`);
        }

        return page;
    },
    progress: {
        color: '#059669',
        showSpinner: false,
    },
    setup({ el, App, props }) {
        mount(App, { target: el, props });
    },
});
