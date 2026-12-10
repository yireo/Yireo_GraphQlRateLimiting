<?php declare(strict_types=1);

namespace Yireo\GraphQlRateLimiting\Test\Integration;

use Laminas\Stdlib\Parameters;
use Magento\Framework\App\Request\Http;
use Magento\Framework\HTTP\Header;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Yireo\GraphQlRateLimiting\Request\Identification;
use Yireo\IntegrationTestHelper\Test\Integration\AbstractTestCase;

class IdentificationTest extends AbstractTestCase
{
    public function testClientIdIsRemoteAddress(): void
    {
        $this->assertSame('192.0.2.10', $this->createIdentification(['REMOTE_ADDR' => '192.0.2.10'])->getClientId());
    }

    public function testIpv4MappedAddressEqualsIpv4Address(): void
    {
        $this->assertSame(
            '192.0.2.10',
            $this->createIdentification(['REMOTE_ADDR' => '::ffff:192.0.2.10'])->getClientId()
        );
    }

    public function testIpv6AddressesAreGroupedByNetwork(): void
    {
        $this->assertSame(
            $this->createIdentification(['REMOTE_ADDR' => '2001:db8:1:2::1'])->getClientId(),
            $this->createIdentification(['REMOTE_ADDR' => '2001:db8:1:2:ffff::2'])->getClientId()
        );
        $this->assertNotSame(
            $this->createIdentification(['REMOTE_ADDR' => '2001:db8:1:2::1'])->getClientId(),
            $this->createIdentification(['REMOTE_ADDR' => '2001:db8:1:3::1'])->getClientId()
        );
    }

    /**
     * @magentoConfigFixture default/graphql_rate_limiting/settings/identify_by_user_agent 1
     * @magentoConfigFixture current_store graphql_rate_limiting/settings/identify_by_user_agent 1
     */
    public function testUserAgentIsAddedWhenConfigured(): void
    {
        $identification = $this->createIdentification(['REMOTE_ADDR' => '192.0.2.10', 'HTTP_USER_AGENT' => 'Foo/1.0']);

        $this->assertSame('192.0.2.10|Foo/1.0', $identification->getClientId());
    }

    public function testUserAgentIsIgnoredByDefault(): void
    {
        $identification = $this->createIdentification(['REMOTE_ADDR' => '192.0.2.10', 'HTTP_USER_AGENT' => 'Foo/1.0']);

        $this->assertSame('192.0.2.10', $identification->getClientId());
    }

    public function testForwardedClientAddressIsUsedBehindTrustedProxy(): void
    {
        $identification = $this->createIdentification(
            ['REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_FOR' => '203.0.113.99, 198.51.100.7, 10.0.0.1'],
            ['x-forwarded-for' => 'HTTP_X_FORWARDED_FOR'],
            ['10.0.0.1']
        );

        $this->assertSame('198.51.100.7', $identification->getClientId());
    }

    public function testMissingRemoteAddressIsUnknown(): void
    {
        $this->assertSame('unknown', $this->createIdentification([])->getClientId());
    }

    private function createIdentification(
        array $server,
        array $alternativeHeaders = [],
        ?array $trustedProxies = null
    ): Identification {
        $request = $this->objectManager->create(Http::class);
        $request->setServer(new Parameters($server));

        return $this->objectManager->create(Identification::class, [
            'httpHeader' => $this->objectManager->create(Header::class, ['httpRequest' => $request]),
            'remoteAddress' => $this->objectManager->create(RemoteAddress::class, [
                'httpRequest' => $request,
                'alternativeHeaders' => $alternativeHeaders,
                'trustedProxies' => $trustedProxies,
            ]),
        ]);
    }
}
