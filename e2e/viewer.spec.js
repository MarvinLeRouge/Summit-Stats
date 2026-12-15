import { viewerTest as test, expect } from './helpers/auth.js';

test.describe('read-only viewer', () => {
    test('sees the shared activity read-only, without write controls', async ({ viewerPage: page }) => {
        await page.goto('/activities');

        await expect(page.getByRole('status')).toContainText('Lecture seule');
        await expect(page.getByRole('heading', { name: 'Sorties partagées' })).toBeVisible();
        await expect(page.getByRole('button', { name: '+ Importer une sortie' })).toHaveCount(0);
        await expect(page.locator('tbody tr')).toHaveCount(1);

        await page.locator('tbody tr').first().click();
        await expect(page).toHaveURL(/\/activities\/\d+/);
        await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
        await expect(page.getByRole('button', { name: 'Supprimer' })).toHaveCount(0);
        await expect(page.getByRole('button', { name: /Recalculer/ })).toHaveCount(0);
        await expect(page.getByText('Partagé avec')).toHaveCount(0);
    });
});
