import { defineConfig } from 'vite';
import laravel, { refreshPaths } from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
            ],
            refresh: [
                ...refreshPaths,
                'app/Livewire/**',
                'app/Http/Livewire/**',
                'app/Filament/**',
                'app/Services/**',
                // 'app/Nova/**',
            ],
        }),
        react({ include: /\.jsx$/ }),
        tailwindcss(),
    ],
});