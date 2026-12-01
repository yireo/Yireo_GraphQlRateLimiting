import {test, expect, configure, LUMA_THEME} from '@yireo-graphql-rate-limiting/graphql-rate-limiting';
import {Page} from '@playwright/test';

const ADMIN_USER = {
    username: 'graphql_rate_limiting_admin',
    password: process.env.GRAPHQL_RATE_LIMITING_ADMIN_PASSWORD || 'P@ssw0rd1234x',
    email: 'graphql_rate_limiting_admin@example.com',
    firstname: 'GraphQL',
    lastname: 'RateLimiting',
    resources: [
        'Magento_Backend::admin',
        'Magento_Backend::stores',
        'Magento_Backend::stores_settings',
        'Magento_Config::config',
        'Yireo_GraphQlRateLimiting::config',
    ],
};

const FIELDS = [
    'enabled',
    'limit_mutations',
    'limit_queries',
    'max_mutations',
    'max_queries',
    'timeframe',
    'identify_by_user_agent',
];

const DEPENDENT_FIELDS = FIELDS.filter(field => field !== 'enabled');

const adminPath = (): string => (process.env.ADMIN_PATH ?? '').trim().replace(/^\/+|\/+$/g, '') || 'admin';

const field = (page: Page, name: string) => page.locator(`#graphql_rate_limiting_settings_${name}`);

async function openConfigSection(page: Page) {
    const result = await configure(page, LUMA_THEME, {
        adminUser: ADMIN_USER,
        config: {
            'admin/security/use_form_key': 0,
            'graphql_rate_limiting/settings/enabled': 1,
        },
    });
    expect(result.adminUser?.errors ?? result.adminUser?.[0]?.errors ?? [], 'Admin user errors').toEqual([]);

    await page.goto('/' + adminPath() + '/');
    await page.locator('#username').fill(ADMIN_USER.username);
    await page.locator('#login').fill(ADMIN_USER.password);
    await page.locator('.action-login').click();
    await expect(page.locator('#username'), 'Admin login failed').toHaveCount(0);

    await page.goto('/' + adminPath() + '/admin/system_config/edit/section/graphql_rate_limiting/');
    await expect(field(page, 'enabled')).toBeVisible();
    await page.waitForFunction(() => {
        const w = window as any;
        return !!w.configForm
            && !!w.jQuery?.('#config-edit-form').data('validator')
            && !!w.jQuery('#save').data('ui-button');
    });
}

test.describe('GraphQL rate limiting configuration', function () {
    test('shows all settings to an admin restricted to the configuration section', async function ({page}) {
        await openConfigSection(page);

        for (const name of FIELDS) {
            await expect(field(page, name), `Field ${name}`).toBeVisible();
        }
    });

    test('hides the dependent settings when the module is disabled', async function ({page}) {
        await openConfigSection(page);

        await field(page, 'enabled').selectOption('0');
        for (const name of DEPENDENT_FIELDS) {
            await expect(field(page, name), `Field ${name}`).toBeHidden();
        }

        await field(page, 'enabled').selectOption('1');
        for (const name of DEPENDENT_FIELDS) {
            await expect(field(page, name), `Field ${name}`).toBeVisible();
        }
    });

    test('rejects a maximum of zero', async function ({page}) {
        await openConfigSection(page);

        await field(page, 'max_mutations').fill('0');
        await page.locator('#save').click();

        await expect(page.locator('#graphql_rate_limiting_settings_max_mutations-error')).toBeVisible();
    });
});
