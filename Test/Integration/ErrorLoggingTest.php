<?php declare(strict_types=1);

namespace Yireo\GraphQlRateLimiting\Test\Integration;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\App\State;
use Magento\Framework\GraphQl\Exception\ExceptionFormatter;
use Magento\GraphQl\Controller\GraphQl;
use Magento\GraphQl\Service\GraphQlRequest;
use Psr\Log\LoggerInterface;
use Yireo\GraphQlRateLimiting\Cache\Type\CacheType;
use Yireo\GraphQlRateLimiting\Rate\Limiter;
use Yireo\IntegrationTestHelper\Test\Integration\GraphQlTestCase;

/**
 * @magentoAppArea graphql
 * @magentoCache full_page disabled
 */
class ErrorLoggingTest extends GraphQlTestCase
{
    private const QUERY = 'query { storeConfig { store_code } }';

    protected function setUp(): void
    {
        parent::setUp();
        $this->objectManager->get(CacheInterface::class)->clean([CacheType::CACHE_TAG]);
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
    public function testDeniedRequestIsNotLoggedInProductionMode(): void
    {
        $graphQlRequest = $this->createProductionGraphQlRequest();
        $graphQlRequest->send(self::QUERY);

        $response = $this->send($graphQlRequest, self::QUERY);
        $this->assertSame(429, $response->getStatusCode());
        $this->assertGraphQlDataHasError(Limiter::ERROR_MSG, json_decode($response->getContent(), true));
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
    public function testUnresolvableDocumentIsNotLoggedAndIsNoServerError(): void
    {
        $response = $this->send($this->createProductionGraphQlRequest(), 'query { ...Missing }');

        $this->assertContains($response->getStatusCode(), [200, 400]);
        $this->assertGraphQlDataHasError('Unknown GraphQL fragment', json_decode($response->getContent(), true));
    }

    private function send(object $graphQlRequest, string $query): HttpResponse
    {
        $this->objectManager->get(HttpResponse::class)->clearHeaders();

        return $graphQlRequest->send($query);
    }

    private function createProductionGraphQlRequest(): object
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->never())->method('critical');
        $logger->expects($this->never())->method('error');

        $appState = $this->createStub(State::class);
        $appState->method('getMode')->willReturn(State::MODE_PRODUCTION);

        $exceptionFormatter = $this->objectManager->create(ExceptionFormatter::class, [
            'appState' => $appState,
            'logger' => $logger,
        ]);
        $this->assertFalse($exceptionFormatter->shouldShowDetail());

        $controller = $this->objectManager->create(GraphQl::class, ['graphQlError' => $exceptionFormatter]);

        // @phpstan-ignore-next-line
        return $this->objectManager->create(GraphQlRequest::class, ['controller' => $controller]);
    }
}
