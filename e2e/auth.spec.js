import { test, expect } from '@playwright/test';
import { getTestEmail, getTestPassword } from './helpers/auth.js';

/** Fills the login form with the given credentials. */
const fillLogin = async (page, email, password) => {
    await page.getByPlaceholder('Email').fill(email);
    await page.getByPlaceholder('Mot de passe').fill(password);
};

test.describe('authentication', () => {
    test('login page renders the email and password inputs and submit button', async ({ page }) => {
        await page.goto('/login');
        await expect(page.getByRole('heading', { name: 'Summit Stats' })).toBeVisible();
        await expect(page.getByPlaceholder('Email')).toBeVisible();
        await expect(page.getByPlaceholder('Mot de passe')).toBeVisible();
        await expect(page.getByRole('button', { name: 'Se connecter' })).toBeVisible();
    });

    test('submit button is disabled when the input is empty', async ({ page }) => {
        await page.goto('/login');
        await expect(page.getByRole('button', { name: 'Se connecter' })).toBeDisabled();
    });

    test('entering an invalid password shows an error message', async ({ page }) => {
        await page.goto('/login');
        await fillLogin(page, getTestEmail(), 'wrong-password-xyz');
        await page.getByRole('button', { name: 'Se connecter' }).click();
        await expect(page.getByText('Email ou mot de passe incorrect')).toBeVisible();
    });

    test('entering a valid password redirects to the dashboard', async ({ page }) => {
        const password = getTestPassword();
        await page.goto('/login');
        await fillLogin(page, getTestEmail(), password);
        await page.getByRole('button', { name: 'Se connecter' }).click();
        await expect(page).toHaveURL('/');
        await expect(page.getByText('Progression')).toBeVisible();
    });

    test('pressing Enter in the input submits the form', async ({ page }) => {
        const password = getTestPassword();
        await page.goto('/login');
        await fillLogin(page, getTestEmail(), password);
        await page.getByPlaceholder('Mot de passe').press('Enter');
        await expect(page).toHaveURL('/');
    });

    test('logout closes the session and redirects to /login', async ({ page }) => {
        // Authenticate via the login UI to open a fresh session.
        // Logging out with TEST_TOKEN would revoke it server-side and break all subsequent tests.
        const password = getTestPassword();
        await page.goto('/login');
        await fillLogin(page, getTestEmail(), password);
        await page.getByRole('button', { name: 'Se connecter' }).click();
        await expect(page).toHaveURL('/');
        await expect(page.getByRole('button', { name: 'Déconnexion' })).toBeVisible();

        await page.getByRole('button', { name: 'Déconnexion' }).click();
        await expect(page).toHaveURL('/login');
        const stored = await page.evaluate(() => localStorage.getItem('summit_session'));
        expect(stored).toBeNull();
    });

    test('accessing a protected route without a token redirects to /login', async ({ page }) => {
        await page.goto('/');
        await expect(page).toHaveURL('/login');
    });
});
