import {test as baseTest, expect, Page} from '@playwright/test';

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

export const ERROR_MSG = 'Too many requests, please try again later';

export type GraphQlResult = {
    status: number,
    retryAfter: string | null,
    cacheControl: string | null,
    body: any,
};

const token = () => process.env.TEST_TOKEN;

export const unique = (prefix: string): string => `${prefix}${Date.now()}${Math.floor(Math.random() * 10000)}`;

/**
 * Every test gets its own user agent and requests are identified by user agent, so counters of earlier tests and
 * runs (which are all sent from the same IP) never interfere
 */
export const test = baseTest.extend({
    userAgent: async ({}, use, testInfo) => {
        await use(`Yireo_GraphQlRateLimiting Playwright ${testInfo.testId} ${unique('')}`);
    },
});

export const DEFAULT_SETTINGS = {
    'graphql_rate_limiting/settings/enabled': 1,
    'graphql_rate_limiting/settings/limit_mutations': 1,
    'graphql_rate_limiting/settings/limit_queries': 0,
    'graphql_rate_limiting/settings/max_mutations': 10,
    'graphql_rate_limiting/settings/max_queries': 100,
    'graphql_rate_limiting/settings/timeframe': 60,
    'graphql_rate_limiting/settings/identify_by_user_agent': 1,
};

/**
 * Send a payload to the Loki_FunctionalTests configure endpoint; the theme is always passed, because the endpoint
 * resets the theme to Magento/luma when it is missing
 */
export async function configure(page: Page, theme: string, payload: Record<string, any> = {}): Promise<any> {
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + token(), {
        form: {config: JSON.stringify({theme, ...payload})},
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    if (data.error) {
        throw new Error('Configure error: ' + data.error);
    }

    const themeErrors: string[] = data.result?.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);

    return data.result ?? {};
}

export async function configureRateLimiting(page: Page, theme: string, settings: Record<string, any> = {}) {
    await configure(page, theme, {config: {...DEFAULT_SETTINGS, ...settings}});
}

/**
 * Open the homepage, bypassing the full page cache, and check that the user agent of this test is used
 */
export async function openStorefront(page: Page) {
    const response = await page.goto('/?graphql_rate_limiting=' + unique(''));
    expect(response, 'Homepage response').not.toBeNull();
    expect(response!.status(), 'Homepage status').toBe(200);
    expect(await page.evaluate(() => navigator.userAgent)).toContain('Yireo_GraphQlRateLimiting Playwright');
}

/**
 * Send a GraphQL request with fetch() from within the storefront page, like a theme or PWA would do
 */
export async function sendGraphQl(page: Page, query: string, method: 'GET' | 'POST' = 'POST'): Promise<GraphQlResult> {
    return page.evaluate(async ({query, method}) => {
        const response = method === 'GET'
            ? await fetch('/graphql?query=' + encodeURIComponent(query), {headers: {'Content-Type': 'application/json'}})
            : await fetch('/graphql', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({query}),
            });

        const text = await response.text();
        let body: any = text;
        try {
            body = JSON.parse(text);
        } catch (error) {
        }

        return {
            status: response.status,
            retryAfter: response.headers.get('Retry-After'),
            cacheControl: response.headers.get('Cache-Control'),
            body,
        };
    }, {query, method});
}

export function expectAllowed(result: GraphQlResult, field: string) {
    expect(result.status, `Response: ${JSON.stringify(result.body).slice(0, 500)}`).toBe(200);
    expect(result.body?.errors, 'GraphQL errors').toBeUndefined();
    expect(result.body?.data?.[field], `GraphQL data of ${field}`).toBeTruthy();
}

export function expectDenied(result: GraphQlResult, timeframe: number) {
    expect(result.status, `Response: ${JSON.stringify(result.body).slice(0, 500)}`).toBe(429);
    expect(result.body?.errors?.[0]?.message).toBe(ERROR_MSG);

    const retryAfter = Number(result.retryAfter);
    expect(retryAfter, 'Retry-After header').toBeGreaterThanOrEqual(1);
    expect(retryAfter, 'Retry-After header').toBeLessThanOrEqual(timeframe);
    expect(result.cacheControl ?? '', 'Cache-Control header').toMatch(/no-store|no-cache/);
}

/**
 * Return the number of items in the cart, as loaded by both Luma and Hyva from the customer section data
 */
export async function getCartCount(page: Page): Promise<number> {
    const response = await page.request.get('/customer/section/load/?sections=cart&force_new_section_timestamp=true&_=' + Date.now());
    expect(response.ok(), 'Customer section data').toBeTruthy();
    const data = await response.json();

    return Number(data.cart?.summary_count ?? 0);
}

export {expect};
