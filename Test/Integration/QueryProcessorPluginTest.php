<?php declare(strict_types=1);

namespace Yireo\GraphQlRateLimiting\Test\Integration;

use GraphQL\Language\AST\DocumentNode;
use GraphQL\Language\Parser;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\GraphQl\Query\Fields;
use Magento\Framework\GraphQl\Query\QueryProcessor;
use Magento\Framework\GraphQl\Schema\SchemaGeneratorInterface;
use Magento\GraphQl\Model\Query\ContextFactoryInterface;
use Yireo\GraphQlRateLimiting\Cache\Type\CacheType;
use Yireo\GraphQlRateLimiting\Exception\RateLimitExceededException;
use Yireo\GraphQlRateLimiting\Rate\Limiter;
use Yireo\IntegrationTestHelper\Test\Integration\AbstractTestCase;

/**
 * @magentoAppArea graphql
 */
class QueryProcessorPluginTest extends AbstractTestCase
{
    private const QUERY = '{ storeConfig { store_code } }';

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
    public function testStringSourceIsLimited(): void
    {
        $this->assertArrayHasKey('data', $this->process(self::QUERY));

        $this->expectException(RateLimitExceededException::class);
        $this->process(self::QUERY);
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
    public function testDocumentSourceIsLimited(): void
    {
        $this->assertArrayHasKey('data', $this->process(Parser::parse(self::QUERY)));

        $this->expectException(RateLimitExceededException::class);
        $this->expectExceptionMessage(Limiter::ERROR_MSG);
        $this->process(Parser::parse(self::QUERY));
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
    public function testStringAndDocumentSourcesShareBucket(): void
    {
        $this->process(self::QUERY);

        $this->expectException(RateLimitExceededException::class);
        $this->process(Parser::parse(self::QUERY));
    }

    private function process(DocumentNode|string $source): array
    {
        $this->objectManager->get(Fields::class)->setQuery($source);
        $schema = $this->objectManager->get(SchemaGeneratorInterface::class)->generate();

        return $this->objectManager->get(QueryProcessor::class)->process(
            $schema,
            $source,
            $this->objectManager->get(ContextFactoryInterface::class)->create()
        );
    }
}
