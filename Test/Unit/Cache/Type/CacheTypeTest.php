<?php declare(strict_types=1);

namespace Yireo\GraphQlRateLimiting\Test\Unit\Cache\Type;

use Magento\Framework\App\Cache\Type\FrontendPool;
use Magento\Framework\Cache\FrontendInterface;
use PHPUnit\Framework\TestCase;
use Yireo\GraphQlRateLimiting\Cache\Type\CacheType;

class CacheTypeTest extends TestCase
{
    public function testCacheTypeUsesOwnFrontendAndTag(): void
    {
        $frontend = $this->createStub(FrontendInterface::class);
        $frontendPool = $this->createMock(FrontendPool::class);
        $frontendPool->expects($this->once())
            ->method('get')
            ->with('graphql_rate_limiting')
            ->willReturn($frontend);

        $cacheType = new CacheType($frontendPool);

        $this->assertSame('GRAPHQL_RATE_LIMITING', $cacheType->getTag());
        $this->assertSame('graphql_rate_limiting', CacheType::TYPE_IDENTIFIER);
    }

    public function testSavedDataIsTaggedWithCacheTag(): void
    {
        $frontend = $this->createMock(FrontendInterface::class);
        $frontend->expects($this->once())
            ->method('save')
            ->with('data', 'id', $this->callback(
                static fn (array $tags): bool => in_array(CacheType::CACHE_TAG, $tags, true)
            ))
            ->willReturn(true);
        $frontendPool = $this->createStub(FrontendPool::class);
        $frontendPool->method('get')->willReturn($frontend);

        $this->assertTrue((new CacheType($frontendPool))->save('data', 'id'));
    }
}
