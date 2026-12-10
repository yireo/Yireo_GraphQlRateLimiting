<?php declare(strict_types=1);

namespace Yireo\GraphQlRateLimiting\Test\Integration;

use Yireo\GraphQlRateLimiting\Config\Config;
use Yireo\IntegrationTestHelper\Test\Integration\AbstractTestCase;

class ConfigTest extends AbstractTestCase
{
    public function testDefaultValues(): void
    {
        $config = $this->objectManager->get(Config::class);

        $this->assertTrue($config->enabled());
        $this->assertTrue($config->limitMutations());
        $this->assertFalse($config->limitQueries());
        $this->assertSame(10, $config->getMaxMutations());
        $this->assertSame(100, $config->getMaxQueries());
        $this->assertSame(10, $config->getTimeFrameInSeconds());
        $this->assertFalse($config->identifyByUserAgent());
    }

    /**
     * @magentoConfigFixture default/graphql_rate_limiting/settings/enabled 0
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/enabled 0
     * @magentoConfigFixture default/graphql_rate_limiting/settings/limit_mutations 0
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/limit_mutations 0
     * @magentoConfigFixture default/graphql_rate_limiting/settings/limit_queries 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/limit_queries 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/max_mutations 3
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/max_mutations 3
     * @magentoConfigFixture default/graphql_rate_limiting/settings/max_queries 7
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/max_queries 7
     * @magentoConfigFixture default/graphql_rate_limiting/settings/timeframe 42
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/timeframe 42
     * @magentoConfigFixture default/graphql_rate_limiting/settings/identify_by_user_agent 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/identify_by_user_agent 1
     */
    public function testConfiguredValues(): void
    {
        $config = $this->objectManager->get(Config::class);

        $this->assertFalse($config->enabled());
        $this->assertFalse($config->limitMutations());
        $this->assertTrue($config->limitQueries());
        $this->assertSame(3, $config->getMaxMutations());
        $this->assertSame(7, $config->getMaxQueries());
        $this->assertSame(42, $config->getTimeFrameInSeconds());
        $this->assertTrue($config->identifyByUserAgent());
    }
}
