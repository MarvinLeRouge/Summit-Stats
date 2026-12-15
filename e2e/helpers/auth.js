import { test as base } from '@playwright/test';

/**
 * Returns the Sanctum test token from the environment.
 * Throws a clear error if the variable is missing.
 *
 * @returns {string}
 */
export const getTestToken = () => {
    const token = process.env.TEST_TOKEN;
    if (!token) throw new Error('TEST_TOKEN environment variable is required to run E2E tests.');
    return token;
};

/**
 * Returns the test user email from the environment.
 * Throws a clear error if the variable is missing.
 *
 * @returns {string}
 */
export const getTestEmail = () => {
    const email = process.env.TEST_EMAIL;
    if (!email) throw new Error('TEST_EMAIL environment variable is required to run E2E tests.');
    return email;
};

/**
 * Returns the test user password from the environment.
 * Throws a clear error if the variable is missing.
 *
 * @returns {string}
 */
export const getTestPassword = () => {
    const password = process.env.TEST_PASSWORD;
    if (!password) throw new Error('TEST_PASSWORD environment variable is required to run E2E tests.');
    return password;
};

/**
 * Playwright fixture that opens any page already authenticated, bypassing the login UI
 * (whose 5/min throttle the suite would exceed). Every request carries the Sanctum test
 * token as a Bearer header, which the API accepts next to the session cookie, and the
 * session hint of helpers/session.js is set before any page JS runs so the router lets it in.
 *
 * Usage:
 * ```js
 * import { test } from '../helpers/auth.js';
 * test('my test', async ({ authenticatedPage }) => { ... });
 * ```
 */
export const test = base.extend({
    authenticatedPage: async ({ page }, use) => {
        const token = getTestToken();

        await page.setExtraHTTPHeaders({ Authorization: `Bearer ${token}` });
        await page.addInitScript(() => {
            localStorage.setItem('summit_session', '1');
        });

        await use(page);
    },
});

/**
 * Same as authenticatedPage, for the read-only viewer seeded by the E2E workflow (one activity shared
 * with it). Skips the test when TEST_VIEWER_TOKEN is not set, e.g. a local stack without that seed.
 */
export const viewerTest = base.extend({
    viewerPage: async ({ page }, use, testInfo) => {
        const token = process.env.TEST_VIEWER_TOKEN;
        testInfo.skip(!token, 'TEST_VIEWER_TOKEN is not set');

        await page.setExtraHTTPHeaders({ Authorization: `Bearer ${token}` });
        await page.addInitScript(() => {
            localStorage.setItem('summit_session', '1');
            localStorage.setItem('summit_role', 'viewer');
        });

        await use(page);
    },
});

export { expect } from '@playwright/test';
