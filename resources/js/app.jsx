// Las fuentes van dentro del proyecto (paquetes @fontsource): funcionan sin conexión.
import '@fontsource/big-shoulders-display/700';
import '@fontsource/big-shoulders-display/800';
import '@fontsource/funnel-sans/400';
import '@fontsource/funnel-sans/500';
import '@fontsource/funnel-sans/600';
import '../css/app.css';

import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import AppLayout from './Layouts/AppLayout';

// Inertia arranca React con la página que Laravel ha decidido mostrar.
// Cada Inertia::render('Partidos/Index', [...]) del servidor busca aquí
// el archivo resources/js/Pages/Partidos/Index.jsx y le pasa los datos como props.
const pages = import.meta.glob('./Pages/**/*.jsx');

createInertiaApp({
    title: (title) => (title ? `${title} | Log de partidos` : 'Log de partidos'),
    resolve: async (name) => {
        const page = pages[`./Pages/${name}.jsx`];
        if (!page) {
            throw new Error(`No existe la página ${name}`);
        }
        const module = await page();
        const component = module.default;
        // Todas las páginas comparten el mismo marco (cabecera y pie) salvo que definan otro.
        component.layout ??= (content) => <AppLayout>{content}</AppLayout>;
        return component;
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
    progress: {
        color: '#2346d6',
        showSpinner: false,
    },
});
