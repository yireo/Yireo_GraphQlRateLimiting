<?php declare(strict_types=1);

namespace Yireo\GraphQlRateLimiting\Test\Integration;

use ReflectionProperty;
use Yireo\GraphQlRateLimiting\Plugin\GraphQlPlugin;
use Yireo\GraphQlRateLimiting\Plugin\QueryProcessorPlugin;
use Yireo\GraphQlRateLimiting\Rate\Limiter;
use Yireo\IntegrationTestHelper\Test\Integration\AbstractTestCase;

/**
 * @magentoAppArea graphql
 */
class DiTest extends AbstractTestCase
{
    public function testPluginsShareTheSameLimiter(): void
    {
        $limiter = $this->objectManager->get(Limiter::class);

        $this->assertSame($limiter, $this->getLimiter($this->objectManager->get(GraphQlPlugin::class)));
        $this->assertSame($limiter, $this->getLimiter($this->objectManager->get(QueryProcessorPlugin::class)));
    }

    private function getLimiter(object $plugin): Limiter
    {
        return (new ReflectionProperty($plugin, 'limiter'))->getValue($plugin);
    }
}
