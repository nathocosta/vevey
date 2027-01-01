import type { ReactNode } from 'react';
import { ThemeProvider as NextThemeProvider } from 'next-themes';

/** The root view reads the same key before the first paint. */
export function ThemeProvider({ children }: { children: ReactNode }) {
    return (
        <NextThemeProvider
            attribute="class"
            defaultTheme="system"
            enableSystem
            storageKey="vevey.theme"
            disableTransitionOnChange
        >
            {children}
        </NextThemeProvider>
    );
}
