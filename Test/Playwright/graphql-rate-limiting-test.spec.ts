import {test, LUMA_THEME} from '@yireo-graphql-rate-limiting/graphql-rate-limiting';
import {defineGraphQlRateLimitingTests} from '@yireo-graphql-rate-limiting/graphql-rate-limiting-tests';

test.describe('GraphQL rate limiting (Luma)', function () {
    defineGraphQlRateLimitingTests(LUMA_THEME);
});
