import { test, expect } from '@playwright/test';
import fs from 'node:fs';

test('siswa menerima satu soal per permintaan dan dapat mengumpulkan paket', async ({ page }) => {
    const { packet } = JSON.parse(fs.readFileSync('storage/framework/testing/browser-fixture.json', 'utf8'));
    await page.route(/fonts\.google/, route => route.abort());
    await page.goto('/login');
    await page.locator('[name=identity_number]').fill('monitor-student');
    await page.locator('[name=password]').fill('test-password');
    await page.getByRole('button', { name: /masuk/i }).click();
    await page.waitForURL(/dashboard/);
    await page.goto(`/kuis/${packet}/kerjakan`);
    await expect(page.getByText(/Butir paket/)).toHaveCount(0);
    await page.getByRole('checkbox').check();
    await page.getByRole('button', { name: 'Mulai Ujian Sekarang' }).click();
    await expect(page.getByText(/Butir paket/)).toHaveCount(1);
    await page.getByRole('radio').check();
    await page.getByRole('button', { name: 'Selanjutnya' }).click();
    await expect(page.getByText(/Butir paket/)).toHaveCount(2);
    await page.getByRole('radio').check();
    await page.getByRole('button', { name: 'Kumpulkan Ujian', exact: true }).first().click();
    await page.locator('[x-show="submitConfirmModal"] button').last().click();
    await page.waitForURL(/kelas\//);
});
