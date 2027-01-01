import type { ResolvedComponent } from '@inertiajs/react';

/** The page `orders/show` of the server is `features/<group>/orders/pages/show.tsx`. */
export async function findPage(
    pages: Record<string, () => Promise<{ default: ResolvedComponent }>>,
    name: string,
): Promise<ResolvedComponent> {
    const suffix = `/${name.replace(/\/([^/]+)$/, '/pages/$1')}.tsx`;
    const path = Object.keys(pages).find((candidate) => candidate.endsWith(suffix));

    if (!path) {
        throw new Error(`The page "${name}" does not exist: no features/**${suffix}.`);
    }

    return (await pages[path]!()).default;
}
