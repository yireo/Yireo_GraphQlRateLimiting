<?php declare(strict_types=1);

namespace Yireo\GraphQlRateLimiting\Test\Unit\Plugin;

use GraphQL\Error\SyntaxError;
use GraphQL\Language\AST\DocumentNode;
use GraphQL\Language\AST\OperationDefinitionNode;
use GraphQL\Language\Parser;
use Magento\Framework\GraphQl\Query\QueryProcessor;
use Magento\Framework\GraphQl\Query\Resolver\ContextInterface;
use Magento\Framework\GraphQl\Schema;
use PHPUnit\Framework\TestCase;
use Yireo\GraphQlRateLimiting\Exception\RateLimitExceededException;
use Yireo\GraphQlRateLimiting\Plugin\QueryProcessorPlugin;
use Yireo\GraphQlRateLimiting\Rate\Limiter;

class QueryProcessorPluginTest extends TestCase
{
    public function testStringSourceIsParsedAndPassedToLimiter(): void
    {
        $limiter = $this->createMock(Limiter::class);
        $limiter->expects($this->once())
            ->method('limitDocument')
            ->with(
                $this->callback(static function (DocumentNode $document): bool {
                    $operation = $document->definitions[0];
                    return $operation instanceof OperationDefinitionNode && $operation->operation === 'mutation';
                }),
                'M'
            );

        $this->process($limiter, 'mutation M { createEmptyCart }', 'M');
    }

    public function testDocumentSourceIsPassedToLimiterAsIs(): void
    {
        $document = Parser::parse('{ storeConfig { id } }');
        $limiter = $this->createMock(Limiter::class);
        $limiter->expects($this->once())->method('limitDocument')->with($this->identicalTo($document), null);

        $this->process($limiter, $document);
    }

    public function testArgumentsAreReturnedUnchanged(): void
    {
        $schema = $this->createStub(Schema::class);
        $context = $this->createStub(ContextInterface::class);
        $source = 'query Q { storeConfig { id } }';

        $result = (new QueryProcessorPlugin($this->createStub(Limiter::class)))->beforeProcess(
            $this->createStub(QueryProcessor::class),
            $schema,
            $source,
            $context,
            ['foo' => 'bar'],
            'Q'
        );

        $this->assertSame([$schema, $source, $context, ['foo' => 'bar'], 'Q'], $result);
    }

    public function testLimiterExceptionIsPassedOn(): void
    {
        $limiter = $this->createStub(Limiter::class);
        $limiter->method('limitDocument')->willThrowException(
            new RateLimitExceededException(__(Limiter::ERROR_MSG))
        );

        $this->expectException(RateLimitExceededException::class);
        $this->process($limiter, 'mutation { createEmptyCart }');
    }

    public function testInvalidSyntaxThrowsSyntaxError(): void
    {
        $limiter = $this->createMock(Limiter::class);
        $limiter->expects($this->never())->method('limitDocument');

        $this->expectException(SyntaxError::class);
        $this->process($limiter, 'mutation {');
    }

    private function process(Limiter $limiter, DocumentNode|string $source, ?string $operationName = null): array
    {
        return (new QueryProcessorPlugin($limiter))->beforeProcess(
            $this->createStub(QueryProcessor::class),
            $this->createStub(Schema::class),
            $source,
            null,
            null,
            $operationName
        );
    }
}
