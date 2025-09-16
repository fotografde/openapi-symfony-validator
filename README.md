# OpenAPI Symfony Validator

A PHP library for validating Symfony application requests and responses against OpenAPI specifications. This library provides PHPUnit integration through traits and automatic test case generation.

## Features

- 🚀 **Easy PHPUnit Integration**: Use the `OpenApiValidationTrait` in your test classes
- 🔄 **Automatic Test Generation**: Generate test cases from OpenAPI specifications
- 🎯 **Request/Response Validation**: Validate both HTTP requests and responses
- 🗺️ **Path Mapping**: Map OpenAPI paths to your actual application routes
- 🧪 **Symfony Integration**: Works seamlessly with Symfony's test client

## Installation

Install via Composer:

```bash
composer require --dev gpht/openapi-symfony-validator
```

## Requirements

- PHP ^8.4
- Symfony ^6.0|^7.0
- PHPUnit ^10.0|^11.0

## Usage

### Basic Usage with Trait

The easiest way to use this library is with the `OpenApiValidationTrait`:

```php
<?php

declare(strict_types=1);

namespace App\Tests\Imperative;

use Gpht\OpenapiSymfonyValidator\OpenApiValidationTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\Security\Core\User\OidcUser;

final class OpenApiValidationTest extends ImperativeTestCase
{
    use OpenApiValidationTrait;

    public function client(): KernelBrowser
    {
        $user = new OidcUser(
            userIdentifier: 'test-user-123',
            roles: ['ROLE_USER'],
            sub: 'test-user-123',
            email: 'test@example.com',
        );

        return self::$client->loginUser($user);
    }

    public static function openApiPath(): string
    {
        return __DIR__ . '/../../api/sync/public/openapi.yaml';
    }

    public static function apiMap(): array
    {
        return [
            '/workflow-service/product' => '/public/product',
            '/workflow-service/favorite-photos/update-favorite-photo/{guestAccessId}/{photoId}/{role}' => '/public/favorite-photos/update-favorite-photo/{guestAccessId}/{photoId}/{role}',
            '/workflow-service/favorite-photos/get-favorite-for-access-code/{guestAccessId}' => '/public/favorite-photos/get-favorite-for-access-code/{guestAccessId}',
        ];
    }
}
```

The trait will automatically:
1. Generate test cases from your OpenAPI specification
2. Create PHPUnit data providers 
3. Execute tests for each endpoint with the configured client
4. Validate both requests and responses against the OpenAPI schema

### OpenAPI Parameter Requirements

**Important**: All parameters in your OpenAPI specification must have either an `example` or `default` value. The library uses these values to generate test requests.

```yaml
paths:
  /products:
    get:
      summary: Get products
      parameters:
        - name: category
          in: query
          description: Filter products by category
          schema:
            type: string
          example: "prints"
        - name: page
          in: query
          description: Page number for pagination
          schema:
            type: integer
            default: 1
          example: 1
        - name: limit
          in: query
          description: Number of items per page
          schema:
            type: integer
            default: 10
          example: 25
        - name: userId
          in: path
          description: User identifier
          required: true
          schema:
            type: string
          example: "user-123"
```

### Path Mapping

The `apiMap()` method maps OpenAPI paths to your actual application routes:

- **Key**: The path as defined in your OpenAPI specification
- **Value**: The actual route path in your Symfony application

```php
public static function apiMap(): array
{
    return [
        // OpenAPI path => Actual application path
        '/api/users/{id}' => '/public/users/{id}',
        '/api/products' => '/internal/products',
    ];
}
```

### Direct Usage (Advanced)

For complex validation scenarios, you can use the `OpenApiValidator` class directly or fall back to the underlying `league/openapi-psr7-validator` library:

```php
use Gpht\OpenapiSymfonyValidator\OpenApiValidator;
use League\OpenAPIValidation\PSR7\ValidatorBuilder;

// Using OpenApiValidator directly
$validator = new OpenApiValidator('/path/to/openapi.yaml', $pathMappings);
$validator->validateRequestResponse($client, 'GET', '/actual/path', '/openapi/path', [], [], null);

// Using league/openapi-psr7-validator directly for complex cases
$validatorBuilder = new ValidatorBuilder();
$requestValidator = $validatorBuilder->fromYamlFile('/path/to/openapi.yaml')->getRequestValidator();
$responseValidator = $validatorBuilder->getResponseValidator();

// Custom validation logic...
```

## Development

### Code Quality Tools

This project uses [Mago](https://mago.carthage.software/) for code formatting and linting, plus [Psalm](https://psalm.dev/) for static analysis:

```bash
# Format code
composer format

# Check formatting
composer format-check

# Run linter
composer lint

# Run static analysis
composer psalm

# Run all checks
composer format-check && composer lint && composer psalm
```

### Testing

Run the test suite:

```bash
composer test
```

### GitHub Actions

The project includes a comprehensive CI pipeline that runs:
- Mago formatting checks
- Mago linting  
- Psalm static analysis
- PHPUnit tests

## License

MIT

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Run the code quality checks: `composer format-check && composer lint && composer psalm`
5. Run tests: `composer test`
6. Submit a pull request

## Requirements for OpenAPI Specifications

- All parameters must have `example` or `default` values
- Path parameters are automatically replaced in both OpenAPI and actual paths
- Query parameters without values will be excluded from minimal test cases
- The library supports all standard HTTP methods (GET, POST, PUT, PATCH, DELETE, HEAD, OPTIONS)