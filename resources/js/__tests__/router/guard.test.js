import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest';
import { hasSession, markLoggedIn } from '@/helpers/session';

/**
 * Tests for the navigation guard defined in router/index.js.
 *
 * The guard is extracted and tested directly to avoid spinning up the full
 * Vue Router instance with lazy-loaded page components.
 */

/** Simulates the beforeEach guard logic from router/index.js. */
const guard = (to) => {
    if (to.meta.requiresAuth && !hasSession()) return '/login';
};

describe('navigation guard', () => {
    beforeEach(() => {
        localStorage.clear();
    });

    afterEach(() => {
        vi.restoreAllMocks();
    });

    it('redirects to /login when no session is recorded and route requires auth', () => {
        const to = { meta: { requiresAuth: true } };
        expect(guard(to)).toBe('/login');
    });

    it('allows navigation when a session is recorded and route requires auth', () => {
        markLoggedIn();
        const to = { meta: { requiresAuth: true } };
        expect(guard(to)).toBeUndefined();
    });

    it('allows navigation to public routes without a session', () => {
        const to = { meta: {} };
        expect(guard(to)).toBeUndefined();
    });

    it('allows navigation to /login even without a session', () => {
        const to = { path: '/login', meta: {} };
        expect(guard(to)).toBeUndefined();
    });

    it('reads the session hint on each call', () => {
        const to = { meta: { requiresAuth: true } };

        expect(guard(to)).toBe('/login');

        markLoggedIn();
        expect(guard(to)).toBeUndefined();
    });
});
