<?php declare(strict_types=1);

namespace Yireo\GraphQlRateLimiting\Test\Unit\Config;

use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\GraphQlRateLimiting\Config\Config;

class ConfigTest extends TestCase
{
    #[DataProvider('provideGetters')]
    public function testGetterReadsConfigPath(string $method, string $path, mixed $value, mixed $expected): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->expects($this->once())
            ->method('getValue')
            ->with('graphql_rate_limiting/settings/' . $path)
            ->willReturn($value);

        $this->assertSame($expected, (new Config($scopeConfig))->$method());
    }

    public static function provideGetters(): array
    {
        return [
            'enabled' => ['enabled', 'enabled', '1', true],
            'enabled empty' => ['enabled', 'enabled', null, false],
            'limit mutations' => ['limitMutations', 'limit_mutations', '1', true],
            'limit mutations off' => ['limitMutations', 'limit_mutations', '0', false],
            'limit queries' => ['limitQueries', 'limit_queries', '1', true],
            'limit queries empty' => ['limitQueries', 'limit_queries', '', false],
            'max mutations' => ['getMaxMutations', 'max_mutations', '5', 5],
            'max mutations empty' => ['getMaxMutations', 'max_mutations', null, 0],
            'max queries' => ['getMaxQueries', 'max_queries', '100', 100],
            'max queries invalid' => ['getMaxQueries', 'max_queries', 'abc', 0],
            'timeframe' => ['getTimeFrameInSeconds', 'timeframe', '10', 10],
            'timeframe negative' => ['getTimeFrameInSeconds', 'timeframe', '-1', -1],
            'identify by user agent' => ['identifyByUserAgent', 'identify_by_user_agent', '1', true],
            'identify by user agent off' => ['identifyByUserAgent', 'identify_by_user_agent', '0', false],
        ];
    }
}
