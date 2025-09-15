<?php

declare(strict_types=1);

namespace Gpht\OpenapiSymfonyValidator\Tests;

use Gpht\OpenapiSymfonyValidator\OpenApiValidationTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

final class OpenApiValidationTest extends BaseTestCase
{
    use OpenApiValidationTrait;

    public function client(): KernelBrowser
    {
        return self::$client;
    }

    public static function openApiPath(): string
    {
        return __DIR__ . '/fixtures/openapi.yaml';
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