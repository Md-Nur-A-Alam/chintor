import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                // Animated olympiad solutions (site/olympiad/solution.blade.php)
                'resources/js/olympiad-scene.js',
                // CSE Pathway (chintor.com/cse), a separate site in cse/
                'cse/resources/css/cse.css',
                'cse/resources/js/cse.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
