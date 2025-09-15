<?php

declare(strict_types=1);

namespace Gpht\OpenapiSymfonyValidator;

use League\OpenAPIValidation\PSR7\Exception\ValidationFailed;
use League\OpenAPIValidation\PSR7\OperationAddress;
use League\OpenAPIValidation\PSR7\ValidatorBuilder;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;
use Nyholm\Psr7\Uri;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Yaml\Yaml;

final class OpenApiValidator
{
    private ValidatorBuilder $validatorBuilder;
    private PsrHttpFactory $psrHttpFactory;

    public function __construct(
        private readonly string $openApiSpecPath,
        private readonly array $pathMappings = [],
    ) {
        $this->validatorBuilder = new ValidatorBuilder()->fromYamlFile($this->openApiSpecPath);

        $psr17Factory = new Psr17Factory();
        $this->psrHttpFactory = new PsrHttpFactory($psr17Factory, $psr17Factory, $psr17Factory, $psr17Factory);
    }

    /**
     * Internal method to validate request/response against OpenAPI spec.
     *
     * @throws ValidationFailed
     */
    public function validateRequestResponse(
        KernelBrowser $client,
        string $method,
        string $actualPath,
        string $openApiPath,
        array $queryParams,
        array $headers,
        ?string $body,
    ): void {
        $client->request($method, $actualPath, $queryParams, [], $headers, $body);
        $response = $client->getResponse();
        // Create PSR-7 request
        $request = Request::create($actualPath, $method, $queryParams, [], [], [], $body);
        foreach ($headers as $name => $value) {
            $request->headers->set($name, $value);
        }

        /** @var ServerRequest $psrRequest */
        $psrRequest = $this->psrHttpFactory->createRequest($request);
        $psrRequest = $psrRequest->withUri(new Uri($openApiPath));
        $psrResponse = $this->psrHttpFactory->createResponse($response);

        // Validate request
        $requestValidator = $this->validatorBuilder->getRequestValidator();
        $requestValidator->validate($psrRequest);

        // Validate response
        $responseValidator = $this->validatorBuilder->getResponseValidator();

        $operationAddress = new OperationAddress($openApiPath, strtolower($method));
        $responseValidator->validate($operationAddress, $psrResponse);
    }

    /**
     * Generate test cases from OpenAPI specification.
     *
     * @return array<string, array{string, string, string, array<string, mixed>, array<string, string>, string|null}>
     *
     * @throws ValidationFailed
     */
    public function generateTestCases(): array
    {
        $spec = Yaml::parseFile($this->openApiSpecPath);
        $testCases = [];

        if (!isset($spec['paths'])) {
            throw new \RuntimeException('No paths found in OpenAPI spec');
        }

        foreach ($spec['paths'] as $path => $pathData) {
            foreach ($pathData as $method => $operationData) {
                // Skip non-HTTP methods and extensions
                if (!in_array(strtoupper($method), ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'])) {
                    continue;
                }

                $testName = sprintf('%s_%s', strtoupper($method), str_replace(['/', '-'], '_', trim($path, '/')));

                // Extract query and path parameters and their examples/defaults
                $queryParams = [];
                $pathParams = [];
                if (isset($operationData['parameters'])) {
                    foreach ($operationData['parameters'] as $param) {
                        $value = null;
                        if (isset($param['example'])) {
                            $value = $param['example'];
                        } elseif (isset($param['schema']['default'])) {
                            $value = $param['schema']['default'];
                        } elseif (isset($param['schema']['example'])) {
                            $value = $param['schema']['example'];
                        }

                        if (null === $value) {
                            throw new ValidationFailed("'$path' is not having default or example for parameter `{$param['name']}`");
                        }

                        if ('query' === $param['in']) {
                            $queryParams[$param['name']] = $value;
                        } elseif ('path' === $param['in']) {
                            $pathParams[$param['name']] = $value;
                        }
                    }
                }

                // Map the actual endpoint path and replace path parameters
                isset($this->pathMappings[$path]) ?: throw new ValidationFailed("'$path' is not in the provided map");
                $actualPath = $this->pathMappings[$path];

                // Replace path parameters in both OpenAPI path and actual path
                $resolvedOpenApiPath = $path;
                $resolvedActualPath = $actualPath;

                foreach ($pathParams as $paramName => $paramValue) {
                    $placeholder = '{'.$paramName.'}';
                    $resolvedOpenApiPath = str_replace($placeholder, (string) $paramValue, $resolvedOpenApiPath);
                    $resolvedActualPath = str_replace($placeholder, (string) $paramValue, $resolvedActualPath);
                }

                $testCases[$testName] = [
                    strtoupper($method),
                    $resolvedActualPath,
                    $resolvedOpenApiPath,
                    $queryParams,
                    ['Accept' => 'application/json'],
                    null, // body
                ];

                // Create additional test case with minimal params (no query params)
                if (!empty($queryParams)) {
                    $testCases[$testName.'_minimal'] = [
                        strtoupper($method),
                        $resolvedActualPath,
                        $resolvedOpenApiPath,
                        [],
                        ['Accept' => 'application/json'],
                        null,
                    ];
                }
            }
        }

        return $testCases;
    }
}
