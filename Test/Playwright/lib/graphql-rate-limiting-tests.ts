import {
    test,
    expect,
    configure,
    configureRateLimiting,
    openStorefront,
    sendGraphQl,
    expectAllowed,
    expectDenied,
    getCartCount,
    unique,
} from './graphql-rate-limiting';

const CREATE_CART = 'mutation { createEmptyCart }';
const STORE_CONFIG = '{ storeConfig { store_code } }';

/**
 * Shared test cases for Luma and Hyva, so both themes are covered with the very same assertions
 */
export function defineGraphQlRateLimitingTests(theme: string) {
    test('denies a mutation with HTTP 429 after the maximum is reached', async function ({page}) {
        await configureRateLimiting(page, theme, {
            'graphql_rate_limiting/settings/max_mutations': 2,
            'graphql_rate_limiting/settings/timeframe': 60,
        });
        await openStorefront(page);

        expectAllowed(await sendGraphQl(page, CREATE_CART), 'createEmptyCart');
        expectAllowed(await sendGraphQl(page, CREATE_CART), 'createEmptyCart');
        expectDenied(await sendGraphQl(page, CREATE_CART), 60);
        expectDenied(await sendGraphQl(page, CREATE_CART), 60);
    });

    test('allows a mutation again once the timeframe has passed', async function ({page}) {
        await configureRateLimiting(page, theme, {
            'graphql_rate_limiting/settings/max_mutations': 1,
            'graphql_rate_limiting/settings/timeframe': 2,
        });
        await openStorefront(page);

        expectAllowed(await sendGraphQl(page, CREATE_CART), 'createEmptyCart');
        const denied = await sendGraphQl(page, CREATE_CART);
        expectDenied(denied, 2);

        await page.waitForTimeout((Number(denied.retryAfter) + 1) * 1000);
        expectAllowed(await sendGraphQl(page, CREATE_CART), 'createEmptyCart');
    });

    test('does not limit queries when query limiting is disabled', async function ({page}) {
        await configureRateLimiting(page, theme, {
            'graphql_rate_limiting/settings/limit_queries': 0,
            'graphql_rate_limiting/settings/max_queries': 1,
        });
        await openStorefront(page);

        for (let i = 0; i < 5; i++) {
            expectAllowed(await sendGraphQl(page, STORE_CONFIG), 'storeConfig');
        }
    });

    test('does not limit anything when the module is disabled', async function ({page}) {
        await configureRateLimiting(page, theme, {
            'graphql_rate_limiting/settings/enabled': 0,
            'graphql_rate_limiting/settings/max_mutations': 1,
        });
        await openStorefront(page);

        for (let i = 0; i < 3; i++) {
            expectAllowed(await sendGraphQl(page, CREATE_CART), 'createEmptyCart');
        }
    });

    test('does not store a denied GET query in the full page cache', async function ({page, browser}) {
        await configureRateLimiting(page, theme, {
            'graphql_rate_limiting/settings/limit_queries': 1,
            'graphql_rate_limiting/settings/max_queries': 1,
        });
        await openStorefront(page);

        const firstQuery = `{ ${unique('a')}: storeConfig { store_code } }`;
        const secondQuery = `{ ${unique('b')}: storeConfig { store_code } }`;
        expect((await sendGraphQl(page, firstQuery, 'GET')).status).toBe(200);
        expectDenied(await sendGraphQl(page, secondQuery, 'GET'), 60);

        const otherContext = await browser.newContext({
            baseURL: test.info().project.use.baseURL,
            ignoreHTTPSErrors: true,
            userAgent: `Yireo_GraphQlRateLimiting Playwright other ${unique('')}`,
        });
        const otherPage = await otherContext.newPage();
        await otherPage.goto('/?graphql_rate_limiting=' + unique(''));
        const otherResult = await sendGraphQl(otherPage, secondQuery, 'GET');
        await otherContext.close();

        expect(otherResult.status, 'Status for another client').toBe(200);
        expect(otherResult.body?.errors, 'Errors for another client').toBeUndefined();
    });

    test('keeps the storefront working when GraphQL mutations are denied', async function ({page}) {
        const sku = unique('graphql-rate-limiting-');
        const result = await configure(page, theme, {
            product: {sku, name: 'GraphQL Rate Limiting ' + sku, price: 10, qty: 100, tax_class_id: 0},
            config: {
                'graphql_rate_limiting/settings/enabled': 1,
                'graphql_rate_limiting/settings/limit_mutations': 1,
                'graphql_rate_limiting/settings/max_mutations': 1,
                'graphql_rate_limiting/settings/timeframe': 60,
                'graphql_rate_limiting/settings/identify_by_user_agent': 1,
            },
        });
        expect(result.product?.errors ?? [], 'Product could not be created').toEqual([]);
        await openStorefront(page);

        expectAllowed(await sendGraphQl(page, CREATE_CART), 'createEmptyCart');
        expectDenied(await sendGraphQl(page, CREATE_CART), 60);

        const response = await page.goto('/catalog/product/view/id/' + result.product.id);
        expect(response?.status(), 'Product page status').toBe(200);
        await page.locator('#product-addtocart-button').click();

        await expect.poll(() => getCartCount(page), {message: 'Cart count', timeout: 15_000}).toBe(1);
    });
}
