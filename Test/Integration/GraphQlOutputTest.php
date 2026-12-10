<?php declare(strict_types=1);

namespace Yireo\GraphQlRateLimiting\Test\Integration;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\HTTP\Header;
use Magento\GraphQl\Service\GraphQlRequest;
use Yireo\GraphQlRateLimiting\Cache\Type\CacheType;
use Yireo\GraphQlRateLimiting\Rate\Limiter;
use Yireo\IntegrationTestHelper\Test\Integration\GraphQlTestCase;

/**
 * @magentoAppArea graphql
 * @magentoCache full_page disabled
 */
class GraphQlOutputTest extends GraphQlTestCase
{
    private const QUERY = 'query { storeConfig { store_code } }';

    private const OTHER_QUERY = 'query { __typename }';

    protected function setUp(): void
    {
        parent::setUp();
        $this->objectManager->get(CacheInterface::class)->clean([CacheType::CACHE_TAG]);
        $this->setUserAgent('');
    }

    /**
     * @magentoConfigFixture default/graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/limit_queries 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/limit_queries 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/max_queries 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/max_queries 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/timeframe 60
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/timeframe 60
     */
    public function testIfQueryIsDeniedAfterMaxQueries(): void
    {
        $this->assertGraphQlDataHasData('storeConfig', $this->getGraphQlQueryData(self::QUERY));

        $response = $this->send(self::QUERY);
        $this->assertSame(429, $response->getStatusCode());
        $this->assertNotEmpty($response->getHeader('Retry-After'));
        $this->assertGraphQlDataHasError(Limiter::ERROR_MSG, json_decode($response->getContent(), true));
    }

    /**
     * @magentoCache graphql_rate_limiting disabled
     * @magentoConfigFixture default/graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/limit_queries 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/limit_queries 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/max_queries 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/max_queries 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/timeframe 60
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/timeframe 60
     */
    public function testIfQueryIsDeniedWhenCacheTypeIsDisabled(): void
    {
        $this->getGraphQlQueryData(self::QUERY);
        $this->assertGraphQlDataHasError(Limiter::ERROR_MSG, $this->getGraphQlQueryData(self::QUERY));
    }

    /**
     * @magentoConfigFixture default/graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/limit_queries 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/limit_queries 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/max_queries 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/max_queries 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/timeframe 60
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/timeframe 60
     */
    public function testIfAliasesAreCountedSeparately(): void
    {
        $queryData = $this->getGraphQlQueryData('query { a: storeConfig { store_code } b: storeConfig { store_code } }');
        $this->assertGraphQlDataHasError(Limiter::ERROR_MSG, $queryData);
    }

    /**
     * @magentoConfigFixture default/graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/limit_queries 0
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/limit_queries 0
     * @magentoConfigFixture default/graphql_rate_limiting/settings/max_queries 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/max_queries 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/timeframe 60
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/timeframe 60
     */
    public function testIfQueriesAreNotLimitedWhenDisabled(): void
    {
        $this->getGraphQlQueryData(self::QUERY);
        $this->assertGraphQlDataHasData('storeConfig', $this->getGraphQlQueryData(self::QUERY));
    }

    /**
     * @magentoConfigFixture default/graphql_rate_limiting/settings/enabled 0
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/enabled 0
     * @magentoConfigFixture default/graphql_rate_limiting/settings/limit_queries 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/limit_queries 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/max_queries 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/max_queries 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/timeframe 60
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/timeframe 60
     */
    public function testIfNothingIsLimitedWhenModuleIsDisabled(): void
    {
        $this->getGraphQlQueryData(self::QUERY);
        $this->assertSame(200, $this->send(self::QUERY)->getStatusCode());
    }

    /**
     * @magentoConfigFixture default/graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/limit_queries 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/limit_queries 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/max_queries 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/max_queries 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/timeframe 60
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/timeframe 60
     */
    public function testIfRenamedFragmentsDoNotBypassLimit(): void
    {
        $this->assertGraphQlDataHasData(
            'storeConfig',
            $this->getGraphQlQueryData('query { ...A } fragment A on Query { storeConfig { store_code } }')
        );

        $response = $this->send('query { ...B } fragment B on Query { storeConfig { store_code } }');
        $this->assertSame(429, $response->getStatusCode());
    }

    /**
     * @magentoConfigFixture default/graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/limit_queries 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/limit_queries 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/max_queries 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/max_queries 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/timeframe 60
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/timeframe 60
     */
    public function testIfDifferentRootFieldsAreCountedSeparately(): void
    {
        $this->getGraphQlQueryData(self::QUERY);

        $this->assertGraphQlDataHasData(
            '__typename',
            $this->getGraphQlQueryData(self::OTHER_QUERY)
        );
    }

    /**
     * @magentoConfigFixture default/graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/limit_queries 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/limit_queries 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/max_queries 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/max_queries 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/timeframe 60
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/timeframe 60
     */
    public function testIfStatusIsResetForNextRequest(): void
    {
        $this->getGraphQlQueryData(self::QUERY);
        $this->assertSame(429, $this->send(self::QUERY)->getStatusCode());

        $response = $this->send(self::OTHER_QUERY);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertFalse($response->getHeader('Retry-After'));
    }

    /**
     * @magentoConfigFixture default/graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/limit_queries 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/limit_queries 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/max_queries 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/max_queries 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/timeframe 60
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/timeframe 60
     */
    public function testIfDeniedResponseIsNotCacheable(): void
    {
        $this->getGraphQlQueryData(self::QUERY);
        $response = $this->send(self::QUERY);

        $this->assertSame(429, $response->getStatusCode());
        $cacheControl = $response->getHeader('Cache-Control');
        $this->assertNotFalse($cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl->getFieldValue());
        $retryAfter = (int)$response->getHeader('Retry-After')->getFieldValue();
        $this->assertGreaterThanOrEqual(1, $retryAfter);
        $this->assertLessThanOrEqual(60, $retryAfter);
    }

    /**
     * @magentoConfigFixture default/graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/limit_queries 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/limit_queries 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/max_queries 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/max_queries 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/timeframe 60
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/timeframe 60
     * @magentoConfigFixture default/graphql_rate_limiting/settings/identify_by_user_agent 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/identify_by_user_agent 1
     */
    public function testIfUserAgentsAreCountedSeparatelyWhenConfigured(): void
    {
        $this->setUserAgent('Agent/A');
        $this->assertSame('Agent/A', $this->objectManager->get(Header::class)->getHttpUserAgent());
        $this->getGraphQlQueryData(self::QUERY);
        $this->assertSame(429, $this->send(self::QUERY)->getStatusCode());

        $this->setUserAgent('Agent/B');
        $this->assertSame(200, $this->send(self::QUERY)->getStatusCode());
    }

    /**
     * @magentoConfigFixture default/graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/limit_queries 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/limit_queries 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/max_queries 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/max_queries 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/timeframe 60
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/timeframe 60
     */
    public function testIfUserAgentsAreIgnoredByDefault(): void
    {
        $this->setUserAgent('Agent/A');
        $this->getGraphQlQueryData(self::QUERY);

        $this->setUserAgent('Agent/B');
        $this->assertSame(429, $this->send(self::QUERY)->getStatusCode());
    }

    private function send(string $query): HttpResponse
    {
        $this->objectManager->get(HttpResponse::class)->clearHeaders();

        // @phpstan-ignore-next-line
        return $this->objectManager->get(GraphQlRequest::class)->send($query);
    }

    private function setUserAgent(string $userAgent): void
    {
        $this->objectManager->get(RequestInterface::class)->getServer()->set('HTTP_USER_AGENT', $userAgent);
    }
}
