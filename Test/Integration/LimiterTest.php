<?php declare(strict_types=1);

namespace Yireo\GraphQlRateLimiting\Test\Integration;

use GraphQL\Language\Parser;
use Laminas\Stdlib\Parameters;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Framework\Lock\LockManagerInterface;
use Yireo\GraphQlRateLimiting\Cache\Type\CacheType;
use Yireo\GraphQlRateLimiting\Exception\RateLimitExceededException;
use Yireo\GraphQlRateLimiting\Rate\Limiter;
use Yireo\GraphQlRateLimiting\Request\Identification;
use Yireo\IntegrationTestHelper\Test\Integration\AbstractTestCase;

class LimiterTest extends AbstractTestCase
{
    private const MUTATION = 'mutation { createEmptyCart }';

    protected function setUp(): void
    {
        parent::setUp();
        $this->objectManager->get(CacheInterface::class)->clean([CacheType::CACHE_TAG]);
    }

    /**
     * @magentoConfigFixture default/graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/limit_mutations 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/limit_mutations 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/max_mutations 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/max_mutations 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/timeframe 60
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/timeframe 60
     */
    public function testLockIsReleasedAfterAllowedAndDeniedRequests(): void
    {
        $limiter = $this->createLimiter('192.0.2.10');
        $lockManager = $this->objectManager->get(LockManagerInterface::class);
        $lockName = 'graphql_rate_limiting_' . sha1('192.0.2.10');

        $this->assertTrue($limiter->limitDocument(Parser::parse(self::MUTATION)));
        $this->assertFalse($lockManager->isLocked($lockName));

        $this->assertDenied($limiter);
        $this->assertFalse($lockManager->isLocked($lockName));
    }

    /**
     * @magentoConfigFixture default/graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/limit_mutations 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/limit_mutations 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/max_mutations 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/max_mutations 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/timeframe 60
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/timeframe 60
     */
    public function testCounterIsStoredInCache(): void
    {
        $this->createLimiter('192.0.2.10')->limitDocument(Parser::parse(self::MUTATION));

        $bucket = sha1('mutation|createEmptyCart|192.0.2.10');
        $value = (string)$this->objectManager->get(CacheInterface::class)->load('GRAPHQL_RATE_LIMITING_' . $bucket);
        $this->assertMatchesRegularExpression('/^1:\d+$/', $value);
    }

    /**
     * @magentoConfigFixture default/graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/limit_mutations 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/limit_mutations 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/max_mutations 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/max_mutations 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/timeframe 60
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/timeframe 60
     */
    public function testDifferentRemoteAddressesAreCountedSeparately(): void
    {
        $this->createLimiter('192.0.2.10')->limitDocument(Parser::parse(self::MUTATION));

        $this->assertDenied($this->createLimiter('192.0.2.10'));
        $this->assertTrue($this->createLimiter('192.0.2.11')->limitDocument(Parser::parse(self::MUTATION)));
    }

    /**
     * @magentoConfigFixture default/graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/limit_mutations 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/limit_mutations 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/max_mutations 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/max_mutations 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/timeframe 60
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/timeframe 60
     */
    public function testIpv4MappedAddressSharesBucketWithIpv4Address(): void
    {
        $this->createLimiter('192.0.2.10')->limitDocument(Parser::parse(self::MUTATION));

        $this->assertDenied($this->createLimiter('::ffff:192.0.2.10'));
        $this->assertTrue($this->createLimiter('::ffff:192.0.2.11')->limitDocument(Parser::parse(self::MUTATION)));
    }

    /**
     * @magentoConfigFixture default/graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/enabled 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/limit_mutations 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/limit_mutations 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/max_mutations 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/max_mutations 1
     * @magentoConfigFixture default/graphql_rate_limiting/settings/timeframe 60
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/timeframe 60
     */
    public function testSameIpv6NetworkSharesBucket(): void
    {
        $this->createLimiter('2001:db8:1:2::1')->limitDocument(Parser::parse(self::MUTATION));

        $this->assertDenied($this->createLimiter('2001:db8:1:2::ffff'));
        $this->assertTrue($this->createLimiter('2001:db8:1:3::1')->limitDocument(Parser::parse(self::MUTATION)));
    }

    private function assertDenied(Limiter $limiter): void
    {
        try {
            $limiter->limitDocument(Parser::parse(self::MUTATION));
            $this->fail('Expected the rate limit error');
        } catch (RateLimitExceededException $exception) {
            $this->assertSame(Limiter::ERROR_MSG, $exception->getMessage());
        }
    }

    private function createLimiter(string $remoteAddress): Limiter
    {
        $request = $this->objectManager->create(Http::class);
        $request->setServer(new Parameters(['REMOTE_ADDR' => $remoteAddress]));
        $identification = $this->objectManager->create(Identification::class, [
            'remoteAddress' => $this->objectManager->create(RemoteAddress::class, ['httpRequest' => $request]),
        ]);

        return $this->objectManager->create(Limiter::class, ['requestIdentification' => $identification]);
    }
}
