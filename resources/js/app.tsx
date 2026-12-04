import { createInertiaApp } from '@inertiajs/react';
import MuseumLayout from '@/layouts/museum-layout';

const appName = import.meta.env.VITE_APP_NAME || 'Le Musée des Réussites';

void createInertiaApp({
    title: (title) => (title ? `${title} — ${appName}` : appName),
    layout: () => MuseumLayout,
    progress: {
        color: '#4B5563',
    },
});
