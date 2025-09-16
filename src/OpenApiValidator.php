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
        null|string $body,
    ): void {
        $client->request($method, $actualPath, $queryParams, [], $headers, $body);
        $response = $client->getResponse();
        // Create PSR-7 request
        $request = Request::create($actualPath, $method, $queryParams, [], [], [], $body);
        /** @psalm-suppress MixedAssignment */
        foreach ($headers as $name => $value) {
            /** @psalm-suppress MixedArgument, MixedArgumentTypeCoercion */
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
     * @return array<non-empty-string, list{string, array<array-key, string>|mixed|string, string, array<array-key, mixed>, array{Accept: 'application/json'}, null}>
     *
     * @throws ValidationFailed
     */
    public function generateTestCases(): array
    {
        /** @psalm-suppress MixedAssignment */
        $spec = Yaml::parseFile($this->openApiSpecPath);
        $testCases = [];

        if (!isset($spec['paths'])) {
            throw new \RuntimeException('No paths found in OpenAPI spec');
        }

        /** @psalm-suppress MixedAssignment, MixedArrayAccess */
        foreach ($spec['paths'] as $path => $pathData) {
            /** @psalm-suppress MixedAssignment */
            foreach ($pathData as $method => $operationData) {
                // Skip non-HTTP methods and extensions
                /** @psalm-suppress MixedArgument */
                if (!in_array(
                    strtoupper($method),
                    ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'],
                    true,
                )) {
                    continue;
                }

                /** @psalm-suppress MixedArgument */
                $testName = sprintf('%s_%s', strtoupper($method), str_replace(['/', '-'], '_', trim($path, '/')));

                // Extract query and path parameters and their examples/defaults
                $queryParams = [];
                $pathParams = [];
                if (isset($operationData['parameters'])) {
                    /** @psalm-suppress MixedAssignment, MixedArrayAccess */
                    foreach ($operationData['parameters'] as $param) {
                        $value = null;
                        if (isset($param['example'])) {
                            /** @psalm-suppress MixedAssignment, MixedArrayAccess */
                            $value = $param['example'];
                        } elseif (isset($param['schema']['default'])) {
                            /** @psalm-suppress MixedAssignment, MixedArrayAccess */
                            $value = $param['schema']['default'];
                        } elseif (isset($param['schema']['example'])) {
                            /** @psalm-suppress MixedAssignment, MixedArrayAccess */
                            $value = $param['schema']['example'];
                        }

                        if (null === $value) {
                            /** @psalm-suppress MixedArrayAccess */
                            throw new ValidationFailed(
                                "'{$path}' is not having default or example for parameter `{$param['name']}`",
                            );
                        }

                        if ('query' === $param['in']) {
                            /** @psalm-suppress MixedAssignment, MixedArrayOffset, MixedArrayAccess */
                            $queryParams[$param['name']] = $value;
                        } elseif ('path' === $param['in']) {
                            /** @psalm-suppress MixedAssignment, MixedArrayOffset, MixedArrayAccess */
                            $pathParams[$param['name']] = $value;
                        }
                    }
                }

                // Map the actual endpoint path and replace path parameters
                if (!isset($this->pathMappings[$path])) {
                    throw new ValidationFailed("'{$path}' is not in the provided map");
                }
                /** @psalm-suppress MixedAssignment */
                $actualPath = $this->pathMappings[$path];

                // Replace path parameters in both OpenAPI path and actual path
                $resolvedOpenApiPath = $path;
                /** @psalm-suppress MixedAssignment */
                $resolvedActualPath = $actualPath;

                /** @psalm-suppress MixedAssignment */
                foreach ($pathParams as $paramName => $paramValue) {
                    $placeholder = '{' . $paramName . '}';
                    $resolvedOpenApiPath = str_replace($placeholder, (string) $paramValue, $resolvedOpenApiPath);
                    /** @psalm-suppress MixedArgument */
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
                if ($queryParams !== []) {
                    $testCases[$testName . '_minimal'] = [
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
