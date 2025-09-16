<?php

declare(strict_types=1);

namespace Gpht\OpenapiSymfonyValidator\Tests;

use Gpht\OpenapiSymfonyValidator\OpenApiValidator;
use League\OpenAPIValidation\PSR7\Exception\ValidationFailed;
use PHPUnit\Framework\TestCase;

final class OpenApiValidatorTest extends TestCase
{
    /** @psalm-suppress PropertyNotSetInConstructor */
    private OpenApiValidator $validator;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->validator = new OpenApiValidator(__DIR__ . '/fixtures/openapi.yaml', [
            '/workflow-service/product' => '/public/product',
            '/workflow-service/favorite-photos/update-favorite-photo/{guestAccessId}/{photoId}/{role}' => '/public/favorite-photos/update-favorite-photo/{guestAccessId}/{photoId}/{role}',
            '/workflow-service/favorite-photos/get-favorite-for-access-code/{guestAccessId}' => '/public/favorite-photos/get-favorite-for-access-code/{guestAccessId}',
        ]);
    }

    public function testGenerateTestCasesCreatesExpectedStructure(): void
    {
        $testCases = $this->validator->generateTestCases();

        /** @psalm-suppress RedundantCondition */
        static::assertIsArray($testCases);
        static::assertNotEmpty($testCases);

        foreach ($testCases as $testName => $testCase) {
            /** @psalm-suppress RedundantConditionGivenDocblockType */
            static::assertIsString($testName);
            /** @psalm-suppress RedundantConditionGivenDocblockType */
            static::assertIsArray($testCase);
            static::assertCount(6, $testCase);

            /** @psalm-suppress MixedAssignment */
            [$method, $actualPath, , , , $body] = $testCase;

            // Basic validation that the test case structure is correct
            static::assertNotEmpty($method);
            static::assertNotEmpty($actualPath);
            static::assertNull($body);
        }
    }

    public function testGenerateTestCasesIncludesAllEndpoints(): void
    {
        $testCases = $this->validator->generateTestCases();

        $expectedEndpoints = [
            'GET_workflow_service_product',
            'POST_workflow_service_favorite_photos_update_favorite_photo_{guestAccessId}_{photoId}_{role}',
            'GET_workflow_service_favorite_photos_get_favorite_for_access_code_{guestAccessId}',
        ];

        foreach ($expectedEndpoints as $expectedEndpoint) {
            static::assertArrayHasKey($expectedEndpoint, $testCases);
        }
    }

    public function testGenerateTestCasesWithQueryParameters(): void
    {
        $testCases = $this->validator->generateTestCases();

        static::assertArrayHasKey('GET_workflow_service_product', $testCases);
        /** @psalm-suppress PossiblyUndefinedStringArrayOffset */
        $productTestCase = $testCases['GET_workflow_service_product'];
        /** @psalm-suppress MixedAssignment */
        [$method, $actualPath, $openApiPath, $queryParams] = $productTestCase;

        static::assertSame('GET', $method);
        static::assertSame('/public/product', $actualPath);
        static::assertSame('/workflow-service/product', $openApiPath);
        static::assertArrayHasKey('category', $queryParams);
        static::assertArrayHasKey('page', $queryParams);
        static::assertArrayHasKey('limit', $queryParams);
        /** @psalm-suppress PossiblyUndefinedStringArrayOffset */
        static::assertSame('prints', $queryParams['category']);
        /** @psalm-suppress PossiblyUndefinedStringArrayOffset */
        static::assertSame(1, $queryParams['page']);
        /** @psalm-suppress PossiblyUndefinedStringArrayOffset */
        static::assertSame(25, $queryParams['limit']);
    }

    public function testGenerateTestCasesWithPathParameters(): void
    {
        $testCases = $this->validator->generateTestCases();

        $testKey = 'POST_workflow_service_favorite_photos_update_favorite_photo_{guestAccessId}_{photoId}_{role}';
        static::assertArrayHasKey($testKey, $testCases);
        /** @psalm-suppress PossiblyUndefinedStringArrayOffset */
        $updateFavoriteTestCase = $testCases[$testKey];
        /** @psalm-suppress MixedAssignment */
        [$method, $actualPath, $openApiPath, $queryParams] = $updateFavoriteTestCase;

        static::assertSame('POST', $method);
        static::assertSame(
            '/public/favorite-photos/update-favorite-photo/guest-abc123/photo-def456/guest',
            $actualPath,
        );
        static::assertSame(
            '/workflow-service/favorite-photos/update-favorite-photo/guest-abc123/photo-def456/guest',
            $openApiPath,
        );
        static::assertEmpty($queryParams);
    }

    public function testGenerateTestCasesCreatesMinimalVariants(): void
    {
        $testCases = $this->validator->generateTestCases();

        static::assertArrayHasKey('GET_workflow_service_product_minimal', $testCases);

        /** @psalm-suppress PossiblyUndefinedStringArrayOffset */
        $minimalTestCase = $testCases['GET_workflow_service_product_minimal'];
        /** @psalm-suppress MixedAssignment */
        [$method, $actualPath, $openApiPath, $queryParams] = $minimalTestCase;

        static::assertSame('GET', $method);
        static::assertSame('/public/product', $actualPath);
        static::assertSame('/workflow-service/product', $openApiPath);
        static::assertEmpty($queryParams);
    }

    public function testConstructorThrowsExceptionForMissingPathMapping(): void
    {
        $this->expectException(ValidationFailed::class);
        $this->expectExceptionMessage("'/nonexistent/path' is not in the provided map");

        $validator = new OpenApiValidator(__DIR__ . '/fixtures/simple_openapi.yaml', []);

        $validator->generateTestCases();
    }

    public function testConstructorThrowsExceptionForMissingParameterExample(): void
    {
        $this->expectException(ValidationFailed::class);
        $this->expectExceptionMessage('is not having default or example for parameter');

        $validator = new OpenApiValidator(__DIR__ . '/fixtures/openapi_without_examples.yaml', [
            '/test/path' => '/actual/path',
        ]);

        $validator->generateTestCases();
    }
}
