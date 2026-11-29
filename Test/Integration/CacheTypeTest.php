<?php declare(strict_types=1);

namespace Yireo\GraphQlRateLimiting\Test\Integration;

use Magento\Framework\App\Cache\TypeListInterface;
use Yireo\GraphQlRateLimiting\Cache\Type\CacheType;
use Yireo\GraphQlRateLimiting\Rate\Counter;
use Yireo\IntegrationTestHelper\Test\Integration\AbstractTestCase;

class CacheTypeTest extends AbstractTestCase
{
    public function testCacheTypeIsRegistered(): void
    {
        $types = $this->objectManager->get(TypeListInterface::class)->getTypes();

        $this->assertArrayHasKey(CacheType::TYPE_IDENTIFIER, $types);
        $this->assertSame('GRAPHQL_RATE_LIMITING', $types[CacheType::TYPE_IDENTIFIER]->getData('tags'));
    }

    /**
     * @magentoCache graphql_rate_limiting enabled
     */
    public function testCleaningCacheTypeResetsCounters(): void
    {
        $counter = $this->objectManager->get(Counter::class);
        $expiresAt = time() + 60;
        $counter->save('integration-test', 3, $expiresAt);
        $this->assertSame([3, $expiresAt], $counter->get('integration-test'));

        $this->objectManager->get(TypeListInterface::class)->cleanType(CacheType::TYPE_IDENTIFIER);

        $this->assertSame([0, 0], $counter->get('integration-test'));
    }

    /**
     * @magentoCache graphql_rate_limiting disabled
     */
    public function testCountersAreStoredWhenCacheTypeIsDisabled(): void
    {
        $counter = $this->objectManager->get(Counter::class);
        $expiresAt = time() + 60;
        $counter->save('integration-test-disabled', 2, $expiresAt);

        $this->assertSame([2, $expiresAt], $counter->get('integration-test-disabled'));
    }
}
