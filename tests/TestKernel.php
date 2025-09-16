<?php

declare(strict_types=1);

namespace Gpht\OpenapiSymfonyValidator\Tests;

use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    #[\Override]
    public function registerBundles(): iterable
    {
        return [
            new FrameworkBundle(),
        ];
    }

    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        $container->loadFromExtension('framework', [
            'test' => true,
            'secret' => $_ENV['APP_SECRET'] ?? 'test-secret-' . bin2hex(random_bytes(8)),
            'router' => [
                'resource' => 'kernel::loadRoutes',
                'type' => 'service',
            ],
        ]);
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->add('get_products', '/public/product')->controller([$this, 'getProducts'])->methods(['GET']);

        $routes
            ->add(
                'update_favorite_photo',
                '/public/favorite-photos/update-favorite-photo/{guestAccessId}/{photoId}/{role}',
            )
            ->controller([$this, 'updateFavoritePhoto'])
            ->methods(['POST']);

        $routes
            ->add(
                'get_favorite_for_access_code',
                '/public/favorite-photos/get-favorite-for-access-code/{guestAccessId}',
            )
            ->controller([$this, 'getFavoriteForAccessCode'])
            ->methods(['GET']);
    }

    public function getProducts(Request $request): JsonResponse
    {
        return new JsonResponse([
            'data' => [
                [
                    'id' => 1,
                    'name' => 'Product 1',
                    'price' => 29.99,
                    'description' => 'Description 1',
                ],
            ],
        ]);
    }

    public function updateFavoritePhoto(string $guestAccessId, string $photoId, string $role): JsonResponse
    {
        return new JsonResponse([
            'status' => 'success',
            'message' => 'Favorite photo updated',
            'data' => [
                'guestAccessId' => $guestAccessId,
                'photoId' => $photoId,
                'role' => $role,
            ],
        ]);
    }

    public function getFavoriteForAccessCode(string $guestAccessId): JsonResponse
    {
        return new JsonResponse([
            'status' => 'success',
            'data' => [
                [
                    'id' => 1,
                    'photoId' => 'photo-123',
                    'guestAccessId' => $guestAccessId,
                    'role' => 'guest',
                    'createdAt' => '2025-01-19T12:00:00Z',
                ],
            ],
        ]);
    }
}
