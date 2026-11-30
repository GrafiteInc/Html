// @ts-check
const { test, expect } = require('@playwright/test');

/**
 * Behavior tests for interactive components.
 *
 * These assert on DOM state rather than screenshots, so they stay stable
 * across machines. Fixtures are rendered by tests/visual/serve.php.
 */

/**
 * Collect uncaught page errors (e.g. JS syntax errors in a component's script).
 *
 * @param {import('@playwright/test').Page} page
 * @returns {string[]}
 */
function trackPageErrors(page) {
    /** @type {string[]} */
    const errors = [];

    page.on('pageerror', (error) => errors.push(error.message));

    return errors;
}

/**
 * Install a fake clock that only moves when the test advances it.
 *
 * @param {import('@playwright/test').Page} page
 */
async function pauseClock(page) {
    const now = Date.now();

    await page.clock.install({ time: now });
    await page.clock.pauseAt(now + 1000);
}

/**
 * Every fixture listed on the index page should load and run its JS
 * without throwing. This catches broken component JS even when the
 * component has no dedicated behavior test.
 */
test.describe('smoke: every fixture loads without JS errors', () => {
    const index = require('child_process')
        .execFileSync('php', [require('path').join(__dirname, 'serve.php'), 'index'], { encoding: 'utf8' });
    const fixtures = (index.match(/href="\/([^"]+)"/g) ?? []).map((href) => href.slice(7, -1));

    for (const fixture of fixtures) {
        test(fixture, async ({ page }) => {
            // Never call out to the analytics provider from tests.
            await page.route('**/cdn.usefathom.com/**', (route) => route.abort());

            const errors = trackPageErrors(page);

            const response = await page.goto(`/${fixture}`);
            expect(response?.status()).toBe(200);

            await page.waitForLoadState('load');
            await page.waitForTimeout(250);

            expect(errors).toEqual([]);
        });
    }
});

test.describe('accordion', () => {
    test('toggles a section and closes siblings when one opens', async ({ page }) => {
        await page.goto('/accordion');

        const panels = page.locator('.accordion-collapse');
        const firstButton = page.getByRole('button', { name: 'Section One' });

        // All sections start expanded.
        await expect(panels).toHaveCount(3);
        for (let i = 0; i < 3; i++) {
            await expect(panels.nth(i)).toHaveClass(/\bshow\b/);
        }

        // Clicking an open section collapses it. Wait for the transition to finish,
        // because Bootstrap ignores clicks while a collapse is still animating.
        await firstButton.click();
        await expect(panels.nth(0)).toHaveClass('accordion-collapse collapse');
        await expect(panels.nth(1)).toHaveClass(/\bshow\b/);

        // Re-opening it collapses the other sections (shared data-bs-parent).
        await firstButton.click();
        await expect(panels.nth(0)).toHaveClass(/\bshow\b/);
        await expect(panels.nth(1)).not.toHaveClass(/\bshow\b/);
        await expect(panels.nth(2)).not.toHaveClass(/\bshow\b/);
    });
});

test.describe('alert', () => {
    test('dismissible alert closes when its close button is clicked', async ({ page }) => {
        await page.goto('/alert-dismissible');

        const alert = page.getByRole('alert');
        await expect(alert).toContainText('Dismissible alert.');

        await alert.getByRole('button', { name: 'Close' }).click();
        await expect(page.getByRole('alert')).toHaveCount(0);
    });
});

test.describe('announcement', () => {
    test('closes itself after its timeout', async ({ page }) => {
        await pauseClock(page);
        await page.goto('/announcement');

        const announcement = page.locator('.html-announcement');
        await expect(announcement).toBeVisible();

        // The fixture uses a 999999ms timeout.
        await page.clock.runFor(1000000);
        await expect(announcement).toHaveCount(0);
    });
});

test.describe('modal', () => {
    test('opens from its trigger and closes from the footer button', async ({ page }) => {
        await page.goto('/modal');

        const modal = page.locator('.modal');
        await expect(modal).toBeHidden();

        await page.getByRole('button', { name: 'Open Modal' }).click();
        await expect(modal).toBeVisible();
        await expect(modal).toHaveClass(/\bshow\b/);
        await expect(modal.locator('.modal-title')).toHaveText('Sample Modal');

        await modal.getByRole('button', { name: 'Close' }).click();
        await expect(modal).toBeHidden();
    });
});

test.describe('offcanvas', () => {
    test('opens from its trigger and closes from the close button', async ({ page }) => {
        await page.goto('/offcanvas');

        const panel = page.locator('.offcanvas');
        await expect(panel).not.toHaveClass(/\bshow\b/);

        await page.locator('[data-bs-toggle="offcanvas"]').click();
        await expect(panel).toHaveClass(/\bshow\b/);
        await expect(panel).toBeVisible();

        await panel.getByRole('button', { name: 'Close' }).click();
        await expect(panel).not.toHaveClass(/\bshow\b/);
        await expect(panel).toBeHidden();
    });
});

test.describe('dropdowns', () => {
    for (const fixture of ['dropdown-button', 'dropdown-button-action', 'dropdown-button-group', 'nav-dropdown', 'dropdown-item-button']) {
        test(`${fixture}: toggle opens the menu`, async ({ page }) => {
            await page.goto(`/${fixture}`);

            const menu = page.locator('.dropdown-menu').first();
            await expect(menu).toBeHidden();

            await page.locator('[data-bs-toggle="dropdown"]').first().click();
            await expect(menu).toBeVisible();
            await expect(menu).toHaveClass(/\bshow\b/);
        });
    }

    test('dropdown-item-button: runs its onclick handler', async ({ page }) => {
        await page.goto('/dropdown-item-button');

        await page.locator('[data-bs-toggle="dropdown"]').click();
        await page.locator('button.dropdown-item', { hasText: 'Run action' }).click();

        expect(await page.evaluate(() => /** @type {any} */ (window).__clicked)).toBe('item');
    });
});

test.describe('nav-button', () => {
    test('runs its onclick handler', async ({ page }) => {
        await page.goto('/nav-button');

        const button = page.locator('.nav-item button.nav-link', { hasText: 'Sign out' });
        await expect(button).toBeVisible();
        await button.click();

        expect(await page.evaluate(() => /** @type {any} */ (window).__clicked)).toBe('nav-button');
    });
});

test.describe('popover', () => {
    test('shows its content when clicked and hides on a second click', async ({ page }) => {
        await page.goto('/popover');

        const popover = page.locator('.html-popover');
        await expect(popover).toHaveCount(0);

        const trigger = page.locator('[data-bs-toggle="popover"]');
        await trigger.click();
        await expect(popover).toBeVisible();
        await expect(popover.locator('.popover-body')).toHaveText('This is the popover content.');

        await trigger.click();
        await expect(popover).toHaveCount(0);
    });
});

test.describe('swap', () => {
    test('toggles state and aria-checked on click', async ({ page }) => {
        await page.goto('/swap');

        const swap = page.locator('#visual-swap');
        await expect(swap).toHaveAttribute('aria-checked', 'false');
        await expect(swap).not.toHaveClass(/html-swap-active/);

        await swap.click();
        await expect(swap).toHaveAttribute('aria-checked', 'true');
        await expect(swap).toHaveClass(/html-swap-active/);

        await swap.click();
        await expect(swap).toHaveAttribute('aria-checked', 'false');
        await expect(swap).not.toHaveClass(/html-swap-active/);
    });
});

test.describe('confetti', () => {
    test('fires a canvas on click that is removed after the duration', async ({ page }) => {
        const errors = trackPageErrors(page);
        await page.goto('/confetti');

        const canvas = page.locator('canvas.html-confetti-canvas');
        await expect(canvas).toHaveCount(0);

        await page.getByRole('button', { name: 'Celebrate' }).click();
        await expect(canvas).toHaveCount(1);

        // Default duration is 3000ms.
        await expect(canvas).toHaveCount(0, { timeout: 8000 });
        expect(errors).toEqual([]);
    });
});

test.describe('carousel', () => {
    test('next control advances the active slide', async ({ page }) => {
        await page.goto('/carousel');

        const items = page.locator('.carousel-item');
        await expect(items.nth(1)).toHaveClass(/\bactive\b/);

        await page.locator('.carousel-control-next').click();
        await expect(items.nth(2)).toHaveClass(/\bactive\b/);
        await expect(items.nth(1)).not.toHaveClass(/\bactive\b/);

        await page.locator('.carousel-control-prev').click();
        await expect(items.nth(1)).toHaveClass(/\bactive\b/);
    });
});

test.describe('lightbox', () => {
    test('clicking a thumbnail opens the lightbox overlay', async ({ page }) => {
        await page.goto('/lightbox');
        await page.waitForLoadState('networkidle');

        await page.locator('.lightbox-image-container').first().click();
        await expect(page.locator('.fslightbox-container')).toBeVisible();
    });
});

test.describe('image-compare', () => {
    test('dragging the slider resizes the overlay', async ({ page }) => {
        await page.goto('/image-compare');
        await page.waitForLoadState('networkidle');

        const overlay = page.locator('.img-comp-overlay');
        const slider = page.locator('.img-comp-slider');
        await expect(slider).toBeVisible();

        const startWidth = await overlay.evaluate((el) => el.getBoundingClientRect().width);
        expect(startWidth).toBeCloseTo(200, 0);

        const box = await slider.boundingBox();
        if (! box) throw new Error('slider has no bounding box');

        await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2);
        await page.mouse.down();
        await page.mouse.move(box.x + box.width / 2 - 100, box.y + box.height / 2, { steps: 5 });
        await page.mouse.up();

        const endWidth = await overlay.evaluate((el) => el.getBoundingClientRect().width);
        expect(endWidth).toBeLessThan(startWidth - 50);
    });
});

test.describe('magnetic-button', () => {
    test('follows the cursor and resets on mouseleave', async ({ page }) => {
        await page.goto('/magnetic-button');

        const button = page.locator('#visual-magnetic-button');
        const box = await button.boundingBox();
        if (! box) throw new Error('button has no bounding box');

        // Off-center but inside the rounded corners, so the button gets the mousemove.
        await page.mouse.move(box.x + box.width * 0.8, box.y + box.height * 0.75);
        await expect.poll(() => button.evaluate((el) => el.style.transform)).toMatch(/^translate\(\d+(\.\d+)?px, \d+(\.\d+)?px\)$/);
        expect(await button.evaluate((el) => el.style.transform)).not.toBe('translate(0px, 0px)');

        await page.mouse.move(0, 0);
        await expect.poll(() => button.evaluate((el) => el.style.transform)).toBe('translate(0px, 0px)');
    });
});

test.describe('tilt', () => {
    test('tilts toward the cursor on hover', async ({ page }) => {
        const errors = trackPageErrors(page);
        await page.goto('/tilt');
        await page.waitForLoadState('networkidle');

        const tilt = page.locator('#visual-tilt');
        await expect.poll(() => tilt.evaluate((el) => typeof /** @type {any} */ (el).vanillaTilt), { timeout: 5000 }).toBe('object');

        const box = await tilt.boundingBox();
        if (! box) throw new Error('tilt has no bounding box');

        await page.mouse.move(box.x + 5, box.y + 5);
        const topLeft = await tilt.evaluate((el) => el.style.transform);

        await page.mouse.move(box.x + box.width - 5, box.y + box.height - 5, { steps: 5 });
        await expect.poll(() => tilt.evaluate((el) => el.style.transform)).not.toBe(topLeft);
        expect(errors).toEqual([]);
    });
});

test.describe('word-switcher', () => {
    test('cycles through its words', async ({ page }) => {
        await pauseClock(page);
        await page.goto('/word-switcher');

        const switcher = page.locator('#visual-word-switcher');
        await expect(switcher).toHaveText('Hello');

        // Default switch delay is 3000ms.
        await page.clock.runFor(3100);
        await expect(switcher).toHaveText('World');

        await page.clock.runFor(3000);
        await expect(switcher).toHaveText('Earth');
    });
});

test.describe('countdown', () => {
    test('renders the remaining time and ticks every second', async ({ page }) => {
        await pauseClock(page);
        await page.goto('/countdown');

        const countdown = page.locator('#visual-countdown');

        await page.clock.runFor(1000);
        await expect(countdown).toHaveText(/^\d+d \d+h /);
        const first = await countdown.textContent();

        await page.clock.runFor(2000);
        await expect(countdown).not.toHaveText(first ?? '');
    });
});

test.describe('rating', () => {
    test('renders filled and empty stars for the value', async ({ page }) => {
        await page.goto('/rating');

        const container = page.locator('.visual-test-container');
        await expect(container.locator('.fa-star.text-primary')).toHaveCount(3);
        await expect(container.locator('.fa-star.fa-regular')).toHaveCount(2);
    });
});

test.describe('sort-text-with-icon', () => {
    test('shows sort direction icons and calls the sort handler', async ({ page }) => {
        await page.goto('/sort-text-with-icon');

        // ?field=name&field_order=asc is active in the fixture.
        await expect(page.locator('.sort-name .fa-sort-up')).toHaveCount(1);
        await expect(page.locator('.sort-email .fa-sort')).toHaveCount(1);

        await page.locator('.sort-name .html-component-pointer').click();
        await page.locator('.sort-email .html-component-pointer').click();

        expect(await page.evaluate(() => /** @type {any} */ (window).__sortCalls)).toEqual([
            ['name', 'desc'],
            ['email', 'desc'],
        ]);

        await expect(page.locator('.sort-name .html-component-pointer')).toHaveCSS('cursor', 'pointer');
    });
});

test.describe('dock', () => {
    test('marks the active item and magnifies items near the cursor', async ({ page }) => {
        await page.goto('/dock');

        const items = page.locator('#visual-dock .html-dock-item');
        await expect(items).toHaveCount(3);
        await expect(items.nth(0).locator('.html-dock-item-active-dot')).toHaveCount(1);
        await expect(items.nth(1).locator('.html-dock-item-active-dot')).toHaveCount(0);

        const box = await items.nth(1).boundingBox();
        if (! box) throw new Error('dock item has no bounding box');

        await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2);
        await expect.poll(() => items.nth(1).evaluate((el) => el.style.transform)).toBe('scale(1.6)');

        await page.mouse.move(0, 0);
        await expect.poll(() => items.nth(1).evaluate((el) => el.style.transform)).toBe('scale(1)');
    });
});

test.describe('lottie', () => {
    test('renders an SVG animation and plays on click', async ({ page }) => {
        const errors = trackPageErrors(page);
        await page.goto('/lottie');

        const lottie = page.locator('#visual-lottie');
        await expect(lottie.locator('svg')).toBeVisible({ timeout: 10000 });

        await lottie.click();
        await page.waitForTimeout(300);

        expect(errors).toEqual([]);
    });
});

test.describe('fathom', () => {
    test('injects the analytics script with the configured site key', async ({ page }) => {
        await page.route('**/cdn.usefathom.com/**', (route) => route.abort());
        await page.goto('/fathom');

        const script = page.locator('script[src="https://cdn.usefathom.com/script.js"]');
        await expect(script).toHaveCount(1);
        await expect(script).toHaveAttribute('data-site', 'TESTKEY');
        await expect(script).toHaveAttribute('defer', '');
    });
});

test.describe('cookie-consent', () => {
    const DAY = 24 * 60 * 60;

    /**
     * @param {import('@playwright/test').Page} page
     */
    async function consentCookie(page) {
        const cookie = (await page.context().cookies()).find((c) => c.name === 'html_cookie_consent');

        return cookie ? { ...cookie, state: JSON.parse(decodeURIComponent(cookie.value)) } : null;
    }

    /**
     * @param {import('@playwright/test').Page} page
     */
    async function consentCalls(page) {
        return page.evaluate(() => (window.dataLayer || [])
            .filter((entry) => entry && entry[0] === 'consent')
            .map((entry) => ({ action: entry[1], state: entry[2] })));
    }

    test('shows the banner and holds back gated scripts until a choice is made', async ({ page }) => {
        const errors = trackPageErrors(page);
        await page.goto('/cookie-consent');

        const banner = page.getByRole('region', { name: 'We use cookies' });
        await expect(banner).toBeVisible();
        await expect(banner.getByRole('link', { name: 'Cookie policy' })).toHaveAttribute('href', '/privacy');
        await expect(page.getByRole('button', { name: 'Cookie settings' })).toBeHidden();

        expect(await page.evaluate(() => window.analyticsRan)).toBeUndefined();
        expect(await page.evaluate(() => window.marketingRan)).toBeUndefined();

        const calls = await consentCalls(page);
        expect(calls).toHaveLength(1);
        expect(calls[0].action).toBe('default');
        expect(calls[0].state.analytics_storage).toBe('denied');
        expect(calls[0].state.ad_storage).toBe('denied');
        expect(calls[0].state.security_storage).toBe('granted');

        expect(await consentCookie(page)).toBeNull();
        expect(errors).toEqual([]);
    });

    test('reject all stores a short-lived refusal and keeps scripts blocked', async ({ page }) => {
        await page.goto('/cookie-consent');

        await page.getByRole('region', { name: 'We use cookies' }).getByRole('button', { name: 'Reject all' }).click();

        await expect(page.getByRole('region', { name: 'We use cookies' })).toBeHidden();
        await expect(page.getByRole('button', { name: 'Cookie settings' })).toBeVisible();

        const cookie = await consentCookie(page);
        expect(cookie?.state.status).toBe('rejected');
        expect(cookie?.state.categories).toEqual({ necessary: true, analytics: false, marketing: false, preferences: false });
        expect(cookie?.expires - Date.now() / 1000).toBeGreaterThan(29 * DAY);
        expect(cookie?.expires - Date.now() / 1000).toBeLessThan(31 * DAY);
        expect(await page.evaluate(() => window.analyticsRan)).toBeUndefined();

        await page.reload();
        await expect(page.getByRole('region', { name: 'We use cookies' })).toBeHidden();
        expect(await page.evaluate(() => window.analyticsRan)).toBeUndefined();
    });

    test('accept all runs gated scripts once, updates Consent Mode and fires an event', async ({ page }) => {
        await page.goto('/cookie-consent');
        await page.evaluate(() => {
            document.addEventListener('html:consent', (event) => { window.consentEvent = event.detail; });
        });

        await page.getByRole('region', { name: 'We use cookies' }).getByRole('button', { name: 'Accept all' }).click();

        expect(await page.evaluate(() => window.analyticsRan)).toBe(1);
        expect(await page.evaluate(() => window.marketingRan)).toBe(true);
        expect(await page.evaluate(() => window.consentEvent.state.status)).toBe('accepted');
        expect(await page.evaluate(() => window.consentEvent.initial)).toBe(false);

        const update = (await consentCalls(page)).find((call) => call.action === 'update');
        expect(update?.state.analytics_storage).toBe('granted');
        expect(update?.state.ad_user_data).toBe('granted');

        const cookie = await consentCookie(page);
        expect(cookie?.state.status).toBe('accepted');
        expect(cookie?.expires - Date.now() / 1000).toBeGreaterThan(364 * DAY);

        // Saving again must not run a script twice.
        await page.evaluate(() => window.HtmlCookieConsent.accept());
        expect(await page.evaluate(() => window.analyticsRan)).toBe(1);

        await page.reload();
        await expect(page.getByRole('region', { name: 'We use cookies' })).toBeHidden();
        expect(await page.evaluate(() => window.analyticsRan)).toBe(1);
    });

    test('customize allows single categories with nothing pre-ticked', async ({ page }) => {
        await page.goto('/cookie-consent');

        await page.getByRole('button', { name: 'Customize' }).click();

        const dialog = page.getByRole('dialog', { name: 'Cookie preferences' });
        await expect(dialog).toBeVisible();
        await expect(dialog.getByRole('switch', { name: /Necessary/ })).toBeChecked();
        await expect(dialog.getByRole('switch', { name: /Necessary/ })).toBeDisabled();
        await expect(dialog.getByRole('switch', { name: 'Analytics' })).not.toBeChecked();
        await expect(dialog.getByRole('switch', { name: 'Marketing' })).not.toBeChecked();

        await dialog.getByRole('switch', { name: 'Analytics' }).check();
        await dialog.getByRole('button', { name: 'Save preferences' }).click();

        await expect(dialog).toBeHidden();
        await expect(page.getByRole('button', { name: 'Cookie settings' })).toBeFocused();

        expect(await page.evaluate(() => window.analyticsRan)).toBe(1);
        expect(await page.evaluate(() => window.marketingRan)).toBeUndefined();
        expect((await consentCookie(page))?.state.status).toBe('custom');
    });

    test('withdrawing consent deletes the category cookies and reloads', async ({ page }) => {
        await page.goto('/cookie-consent');
        await page.getByRole('region', { name: 'We use cookies' }).getByRole('button', { name: 'Accept all' }).click();

        await page.context().addCookies([
            { name: '_ga', value: 'GA1.1.1', domain: 'localhost', path: '/' },
            { name: '_ga_ABC123', value: 'GS1.1', domain: 'localhost', path: '/' },
            { name: 'session', value: 'keep', domain: 'localhost', path: '/' },
        ]);

        await page.getByRole('button', { name: 'Cookie settings' }).click();

        const dialog = page.getByRole('dialog', { name: 'Cookie preferences' });
        await expect(dialog.getByRole('switch', { name: 'Analytics' })).toBeChecked();
        await dialog.getByRole('switch', { name: 'Analytics' }).uncheck();

        await Promise.all([
            page.waitForEvent('load'),
            dialog.getByRole('button', { name: 'Save preferences' }).click(),
        ]);

        const names = (await page.context().cookies()).map((c) => c.name);
        expect(names).not.toContain('_ga');
        expect(names).not.toContain('_ga_ABC123');
        expect(names).toContain('session');

        expect(await page.evaluate(() => window.analyticsRan)).toBeUndefined();
        expect(await page.evaluate(() => window.marketingRan)).toBe(true);
        expect((await consentCookie(page))?.state.categories.analytics).toBe(false);
    });

    test('any data-html-consent-open element opens the dialog, and Escape returns focus', async ({ page }) => {
        await page.goto('/cookie-consent');

        const opener = page.getByRole('link', { name: 'Change cookie settings' });
        await opener.focus();
        await opener.press('Enter');

        const dialog = page.getByRole('dialog', { name: 'Cookie preferences' });
        await expect(dialog).toBeVisible();

        await page.keyboard.press('Escape');
        await expect(dialog).toBeHidden();
        await expect(opener).toBeFocused();

        // Closing without choosing leaves the banner up.
        await expect(page.getByRole('region', { name: 'We use cookies' })).toBeVisible();
        expect(await consentCookie(page)).toBeNull();
    });
});
