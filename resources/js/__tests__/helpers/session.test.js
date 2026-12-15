import { describe, it, expect, beforeEach, vi } from 'vitest';

describe('session hint', () => {
    beforeEach(() => {
        localStorage.clear();
        vi.resetModules();
    });

    it('removes the legacy Bearer token on load', async () => {
        localStorage.setItem('sanctum_token', 'old-token');

        await import('@/helpers/session');

        expect(localStorage.getItem('sanctum_token')).toBeNull();
    });

    it('records a login and forgets it on logout', async () => {
        const { hasSession, markLoggedIn, markLoggedOut } = await import('@/helpers/session');

        expect(hasSession()).toBe(false);
        markLoggedIn();
        expect(hasSession()).toBe(true);
        markLoggedOut();
        expect(hasSession()).toBe(false);
    });

    it('records the role at login and forgets it on logout', async () => {
        const { isViewer, markLoggedIn, markLoggedOut } = await import('@/helpers/session');

        markLoggedIn('viewer');
        expect(isViewer()).toBe(true);
        markLoggedOut();
        expect(isViewer()).toBe(false);
    });

    it('treats a session without a stored role as an owner', async () => {
        const { isViewer, markLoggedIn } = await import('@/helpers/session');

        markLoggedIn();
        expect(isViewer()).toBe(false);
        markLoggedIn('owner');
        expect(isViewer()).toBe(false);
    });
});
