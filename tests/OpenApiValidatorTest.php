<?php

declare(strict_types=1);

namespace Gpht\OpenapiSymfonyValidator\Tests;

use Gpht\OpenapiSymfonyValidator\OpenApiValidator;
use League\OpenAPIValidation\PSR7\Exception\ValidationFailed;
use PHPUnit\Framework\TestCase;

final class OpenApiValidatorTest extends TestCase
{
    private OpenApiValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validator = new OpenApiValidator(
            __DIR__ . '/fixtures/openapi.yaml',
            [
                '/workflow-service/product' => '/public/product',
                '/workflow-service/favorite-photos/update-favorite-photo/{guestAccessId}/{photoId}/{role}' => '/public/favorite-photos/update-favorite-photo/{guestAccessId}/{photoId}/{role}',
                '/workflow-service/favorite-photos/get-favorite-for-access-code/{guestAccessId}' => '/public/favorite-photos/get-favorite-for-access-code/{guestAccessId}',
            ]
        );
    }

    public function testGenerateTestCasesCreatesExpectedStructure(): void
    {
        $testCases = $this->validator->generateTestCases();

        $this->assertIsArray($testCases);
        $this->assertNotEmpty($testCases);

        foreach ($testCases as $testName => $testCase) {
            $this->assertIsString($testName);
            $this->assertIsArray($testCase);
            $this->assertCount(6, $testCase);
            
            [$method, $actualPath, $openApiPath, $queryParams, $headers, $body] = $testCase;
            
            $this->assertIsString($method);
            $this->assertIsString($actualPath);
            $this->assertIsString($openApiPath);
            $this->assertIsArray($queryParams);
            $this->assertIsArray($headers);
            $this->assertTrue($body === null || is_string($body));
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
            $this->assertArrayHasKey($expectedEndpoint, $testCases);
        }
    }

    public function testGenerateTestCasesWithQueryParameters(): void
    {
        $testCases = $this->validator->generateTestCases();
        
        $productTestCase = $testCases['GET_workflow_service_product'];
        [$method, $actualPath, $openApiPath, $queryParams, $headers, $body] = $productTestCase;
        
        $this->assertEquals('GET', $method);
        $this->assertEquals('/public/product', $actualPath);
        $this->assertEquals('/workflow-service/product', $openApiPath);
        $this->assertArrayHasKey('category', $queryParams);
        $this->assertArrayHasKey('page', $queryParams);
        $this->assertArrayHasKey('limit', $queryParams);
        $this->assertEquals('prints', $queryParams['category']);
        $this->assertEquals(1, $queryParams['page']);
        $this->assertEquals(25, $queryParams['limit']);
    }

    public function testGenerateTestCasesWithPathParameters(): void
    {
        $testCases = $this->validator->generateTestCases();
        
        $updateFavoriteTestCase = $testCases['POST_workflow_service_favorite_photos_update_favorite_photo_{guestAccessId}_{photoId}_{role}'];
        [$method, $actualPath, $openApiPath, $queryParams, $headers, $body] = $updateFavoriteTestCase;
        
        $this->assertEquals('POST', $method);
        $this->assertEquals('/public/favorite-photos/update-favorite-photo/guest-abc123/photo-def456/guest', $actualPath);
        $this->assertEquals('/workflow-service/favorite-photos/update-favorite-photo/guest-abc123/photo-def456/guest', $openApiPath);
        $this->assertEmpty($queryParams);
    }

    public function testGenerateTestCasesCreatesMinimalVariants(): void
    {
        $testCases = $this->validator->generateTestCases();
        
        $this->assertArrayHasKey('GET_workflow_service_product_minimal', $testCases);
        
        $minimalTestCase = $testCases['GET_workflow_service_product_minimal'];
        [$method, $actualPath, $openApiPath, $queryParams, $headers, $body] = $minimalTestCase;
        
        $this->assertEquals('GET', $method);
        $this->assertEquals('/public/product', $actualPath);
        $this->assertEquals('/workflow-service/product', $openApiPath);
        $this->assertEmpty($queryParams);
    }

    public function testConstructorThrowsExceptionForMissingPathMapping(): void
    {
        $this->expectException(ValidationFailed::class);
        $this->expectExceptionMessage("'/nonexistent/path' is not in the provided map");

        $validator = new OpenApiValidator(
            __DIR__ . '/fixtures/simple_openapi.yaml',
            []
        );

        $validator->generateTestCases();
    }

    public function testConstructorThrowsExceptionForMissingParameterExample(): void
    {
        $this->expectException(ValidationFailed::class);
        $this->expectExceptionMessage("is not having default or example for parameter");

        $validator = new OpenApiValidator(
            __DIR__ . '/fixtures/openapi_without_examples.yaml',
            ['/test/path' => '/actual/path']
        );

        $validator->generateTestCases();
    }
}