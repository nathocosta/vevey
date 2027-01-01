import { router } from '@inertiajs/react';

/**
 * A link loads its page when the pointer rests on it, and that copy is kept for a while. Any write can make it old, so
 * every write that finishes throws the copies away.
 */
export function flushPrefetchAfterWrites(): void {
    router.on('finish', (event) => {
        if (event.detail.visit.method !== 'get') {
            router.flushAll();
        }
    });
}
