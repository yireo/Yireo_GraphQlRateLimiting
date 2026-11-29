import {test, HYVA_THEME} from '@yireo-graphql-rate-limiting/graphql-rate-limiting';
import {defineGraphQlRateLimitingTests} from '@yireo-graphql-rate-limiting/graphql-rate-limiting-tests';

test.describe('GraphQL rate limiting (Hyva)', function () {
    defineGraphQlRateLimitingTests(HYVA_THEME);
});
