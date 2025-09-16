<?php

declare(strict_types=1);

namespace Gpht\OpenapiSymfonyValidator;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

trait OpenApiValidationTrait
{
    private OpenApiValidator $validator;

    abstract public function client(): KernelBrowser;

    abstract public static function openApiPath(): string;

    abstract public static function apiMap(): array;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validator = new OpenApiValidator(self::openApiPath(), self::apiMap());
    }

    #[DataProvider('endpointProvider')]
    public function testEndpointCompliesWithOpenApiSpec(
        string $method,
        string $actualPath,
        string $openApiPath,
        array $queryParams = [],
        array $headers = [],
        null|string $body = null,
    ): void {
        $this->validator->validateRequestResponse(
            $this->client(),
            $method,
            $actualPath,
            $openApiPath,
            $queryParams,
            $headers,
            $body,
        );

        static::assertTrue(true);
    }

    /**
     * Data provider that returns all endpoints to test using examples from OpenAPI spec.
     *
     * @return array<non-empty-string, list{string, array<array-key, string>|mixed|string, string, array<array-key, mixed>, array{Accept: 'application/json'}, null}>
     */
    public static function endpointProvider(): array
    {
        $validator = new OpenApiValidator(self::openApiPath(), self::apiMap());

        return $validator->generateTestCases();
    }
}
