<?php

declare(strict_types=1);

namespace Gpht\OpenapiSymfonyValidator\Tests;

use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpKernel\KernelInterface;

abstract class BaseTestCase extends WebTestCase
{
    protected static null|KernelBrowser $client = null;
    /** @var \Closure|null */
    private \Closure|null $originalExceptionHandler;

    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        // Store the original exception handler
        /** @var \Closure|null $handler */
        $handler = set_exception_handler(null);
        $this->originalExceptionHandler = $handler;
        if ($this->originalExceptionHandler !== null) {
            /** @psalm-suppress MixedArgumentTypeCoercion */
            set_exception_handler($this->originalExceptionHandler);
        }

        if (null === self::$client) {
            self::$client = static::createClient();
        }
    }

    #[\Override]
    protected static function createKernel(array $options = []): KernelInterface
    {
        return new TestKernel('test', true);
    }

    #[\Override]
    protected function tearDown(): void
    {
        // Clean up any exception handlers that may have been set during the test
        set_exception_handler(null);

        // Restore the original exception handler if it existed
        if ($this->originalExceptionHandler !== null) {
            /** @psalm-suppress MixedArgumentTypeCoercion */
            set_exception_handler($this->originalExceptionHandler);
        }

        // Reset client state between tests
        self::$client?->restart();

        parent::tearDown();
    }
}
