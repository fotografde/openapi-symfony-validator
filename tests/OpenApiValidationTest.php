<?php

declare(strict_types=1);

namespace Gpht\OpenapiSymfonyValidator\Tests;

use Gpht\OpenapiSymfonyValidator\OpenApiValidationTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/** @psalm-suppress PropertyNotSetInConstructor */
final class OpenApiValidationTest extends BaseTestCase
{
    use OpenApiValidationTrait;

    #[\Override]
    public function client(): KernelBrowser
    {
        return self::$client ?? throw new \RuntimeException('Client not initialized');
    }

    #[\Override]
    public static function openApiPath(): string
    {
        return __DIR__ . '/fixtures/openapi.yaml';
    }

    #[\Override]
    public static function apiMap(): array
    {
        return [
            '/workflow-service/product' => '/public/product',
            '/workflow-service/favorite-photos/update-favorite-photo/{guestAccessId}/{photoId}/{role}' => '/public/favorite-photos/update-favorite-photo/{guestAccessId}/{photoId}/{role}',
            '/workflow-service/favorite-photos/get-favorite-for-access-code/{guestAccessId}' => '/public/favorite-photos/get-favorite-for-access-code/{guestAccessId}',
        ];
    }
}
