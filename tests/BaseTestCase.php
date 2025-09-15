<?php

declare(strict_types=1);

namespace Gpht\OpenapiSymfonyValidator\Tests;

use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpKernel\KernelInterface;

abstract class BaseTestCase extends WebTestCase
{
    protected static ?KernelBrowser $client = null;
    private $originalExceptionHandler = null;

    protected function setUp(): void
    {
        parent::setUp();

        // Store the original exception handler
        $this->originalExceptionHandler = set_exception_handler(null);
        if ($this->originalExceptionHandler !== null) {
            set_exception_handler($this->originalExceptionHandler);
        }

        if (null === self::$client) {
            self::$client = static::createClient();
        }
    }

    protected static function createKernel(array $options = []): KernelInterface
    {
        return new TestKernel('test', true);
    }

    protected function tearDown(): void
    {
        // Clean up any exception handlers that may have been set during the test
        set_exception_handler(null);

        // Restore the original exception handler if it existed
        if ($this->originalExceptionHandler !== null) {
            set_exception_handler($this->originalExceptionHandler);
        }

        // Reset client state between tests
        if (self::$client) {
            self::$client->restart();
        }

        parent::tearDown();
    }
}