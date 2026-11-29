<?php declare(strict_types=1);

namespace Yireo\GraphQlRateLimiting\Test\Unit\Request;

use GraphQL\Language\Parser;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\GraphQlRateLimiting\Exception\RequestParsingException;
use Yireo\GraphQlRateLimiting\Request\Information;

class InformationTest extends TestCase
{
    #[DataProvider('provideDocuments')]
    public function testOperationTypeAndRootFields(
        string $source,
        ?string $operationName,
        string $expectedType,
        array $expectedFields
    ): void {
        $information = new Information();
        $document = Parser::parse($source);

        $this->assertSame($expectedType, $information->getOperation($document, $operationName)->operation);
        $this->assertSame($expectedFields, $information->getRootFieldNames($document, $operationName));
    }

    public static function provideDocuments(): array
    {
        return [
            'query' => ['query { helloWorld { hello } }', null, 'query', ['helloWorld']],
            'shorthand query' => ['{ helloWorld { hello } }', null, 'query', ['helloWorld']],
            'mutation' => ['mutation { createEmptyCart }', null, 'mutation', ['createEmptyCart']],
            'named fragment spread' => [
                'mutation { ...Random123 } fragment Random123 on Mutation { generateCustomerToken { token } }',
                null,
                'mutation',
                ['generateCustomerToken'],
            ],
            'fragment defined before mutation' => [
                'fragment F on Mutation { generateCustomerToken { token } } mutation { ...F }',
                null,
                'mutation',
                ['generateCustomerToken'],
            ],
            'aliases' => [
                'mutation { a: generateCustomerToken { token } b: generateCustomerToken { token } createEmptyCart }',
                null,
                'mutation',
                ['generateCustomerToken', 'generateCustomerToken', 'createEmptyCart'],
            ],
            'inline fragment' => [
                'mutation { ... on Mutation { a: createEmptyCart b: createEmptyCart } }',
                null,
                'mutation',
                ['createEmptyCart', 'createEmptyCart'],
            ],
            'same response key is merged' => [
                'query { products { total_count } products { total_count } }',
                null,
                'query',
                ['products'],
            ],
            'operation selected by name' => [
                'query Q { products { total_count } } mutation M { createEmptyCart }',
                'M',
                'mutation',
                ['createEmptyCart'],
            ],
            'inline fragment inside named fragment' => [
                'mutation { ...A } fragment A on Mutation { ... on Mutation { createEmptyCart } }',
                null,
                'mutation',
                ['createEmptyCart'],
            ],
            'same fragment spread twice' => [
                'mutation { ...A ...A } fragment A on Mutation { createEmptyCart }',
                null,
                'mutation',
                ['createEmptyCart'],
            ],
            'operation selected by name after fragments' => [
                'fragment F on Mutation { createEmptyCart } query Q { storeConfig { id } } mutation M { ...F }',
                'M',
                'mutation',
                ['createEmptyCart'],
            ],
            'single operation with empty operation name' => [
                'mutation { createEmptyCart }',
                '',
                'mutation',
                ['createEmptyCart'],
            ],
            'subscription' => ['subscription { foo }', null, 'subscription', ['foo']],
            'cyclic fragments' => [
                'query { ...A } fragment A on Query { ...B storeConfig { id } } fragment B on Query { ...A }',
                null,
                'query',
                ['storeConfig'],
            ],
        ];
    }

    #[DataProvider('provideInvalidDocuments')]
    public function testUnresolvableDocumentThrowsException(string $source, ?string $operationName): void
    {
        $this->expectException(RequestParsingException::class);
        (new Information())->getRootFieldNames(Parser::parse($source), $operationName);
    }

    public static function provideInvalidDocuments(): array
    {
        return [
            'multiple operations without name' => ['query Q { a } mutation M { b }', null],
            'unknown operation name' => ['query Q { a }', 'Other'],
            'only fragments' => ['fragment F on Query { a }', null],
            'unknown fragment' => ['query { ...Missing }', null],
            'unknown fragment inside inline fragment' => ['query { ... on Query { ...Missing } }', null],
            'anonymous operation selected by name' => ['query { a }', 'Q'],
        ];
    }

    public function testParsingExceptionIsClientSafeInputException(): void
    {
        try {
            (new Information())->getRootFieldNames(Parser::parse('query { ...Missing }'));
            $this->fail('Expected a RequestParsingException');
        } catch (RequestParsingException $exception) {
            $this->assertInstanceOf(GraphQlInputException::class, $exception);
            $this->assertTrue($exception->isClientSafe());
            $this->assertSame('Unknown GraphQL fragment', $exception->getMessage());
        }
    }
}
