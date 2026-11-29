<?php declare(strict_types=1);

namespace Yireo\GraphQlRateLimiting\Test\Unit\Rate;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\GraphQlRateLimiting\Cache\Type\CacheType;
use Yireo\GraphQlRateLimiting\Rate\Counter;

class CounterTest extends TestCase
{
    public function testUnknownBucketIsEmpty(): void
    {
        $this->assertSame([0, 0], (new Counter(new InMemoryCache()))->get('foo'));
    }

    public function testSavedValueIsReturnedAndTagged(): void
    {
        $cache = new InMemoryCache();
        $counter = new Counter($cache);
        $expiresAt = time() + 60;
        $counter->save('foo', 3, $expiresAt);

        $this->assertSame([3, $expiresAt], $counter->get('foo'));
        $this->assertSame([CacheType::CACHE_TAG], $cache->tags['GRAPHQL_RATE_LIMITING_foo']);
    }

    public function testExpiredWindowIsEmpty(): void
    {
        $counter = new Counter(new InMemoryCache());
        $counter->save('foo', 3, time() - 1);

        $this->assertSame([0, 0], $counter->get('foo'));
    }

    public function testCorruptValueIsEmpty(): void
    {
        $cache = new InMemoryCache();
        $cache->data['GRAPHQL_RATE_LIMITING_foo'] = 'O:8:"stdClass":0:{}';

        $this->assertSame([0, 0], (new Counter($cache))->get('foo'));
    }

    #[DataProvider('provideCorruptValues')]
    public function testMalformedValueIsEmpty(string $value): void
    {
        $cache = new InMemoryCache();
        $cache->data['GRAPHQL_RATE_LIMITING_foo'] = $value;

        $this->assertSame([0, 0], (new Counter($cache))->get('foo'));
    }

    public static function provideCorruptValues(): array
    {
        $expiresAt = (string)(time() + 60);

        return [
            'non-numeric count' => ['abc:' . $expiresAt],
            'non-numeric expiry' => ['3:abc'],
            'negative count' => ['-1:' . $expiresAt],
            'missing expiry' => ['3'],
            'too many parts' => ['3:' . $expiresAt . ':1'],
            'empty' => [''],
        ];
    }

    public function testValueIsStoredWithPrefixedKey(): void
    {
        $cache = new InMemoryCache();
        $expiresAt = time() + 60;
        (new Counter($cache))->save('foo', 3, $expiresAt);

        $this->assertSame(['GRAPHQL_RATE_LIMITING_foo' => '3:' . $expiresAt], $cache->data);
    }

    public function testLifetimeIsRemainingWindow(): void
    {
        $cache = new InMemoryCache();
        (new Counter($cache))->save('foo', 1, time() + 60);

        $this->assertGreaterThanOrEqual(59, $cache->lifetimes['GRAPHQL_RATE_LIMITING_foo']);
        $this->assertLessThanOrEqual(60, $cache->lifetimes['GRAPHQL_RATE_LIMITING_foo']);
    }

    public function testLifetimeIsAtLeastOneSecond(): void
    {
        $cache = new InMemoryCache();
        (new Counter($cache))->save('foo', 1, time() - 10);

        $this->assertSame(1, $cache->lifetimes['GRAPHQL_RATE_LIMITING_foo']);
    }

    public function testBucketsAreIndependent(): void
    {
        $counter = new Counter(new InMemoryCache());
        $expiresAt = time() + 60;
        $counter->save('foo', 3, $expiresAt);

        $this->assertSame([0, 0], $counter->get('bar'));
    }
}
