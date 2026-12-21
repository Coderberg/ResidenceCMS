<?php

declare(strict_types=1);

namespace App\Tests\Unit\Middleware;

use App\Middleware\ThrottleRequests;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\LimiterInterface;
use Symfony\Component\RateLimiter\RateLimit;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

final class ThrottleRequestsTest extends TestCase
{
    public function testAcceptedRequestDoesNotThrow(): void
    {
        $throttle = new ThrottleRequests($this->factoryAccepting(true));

        $throttle->handle(Request::create('/en/login', 'POST'));

        $this->expectNotToPerformAssertions();
    }

    public function testRejectedRequestThrows(): void
    {
        $throttle = new ThrottleRequests($this->factoryAccepting(false));

        $this->expectException(TooManyRequestsHttpException::class);
        $throttle->handle(Request::create('/en/login', 'POST'));
    }

    private function factoryAccepting(bool $accepted): RateLimiterFactoryInterface
    {
        $rateLimit = $this->createMock(RateLimit::class);
        $rateLimit->method('isAccepted')->willReturn($accepted);

        $limiter = $this->createMock(LimiterInterface::class);
        $limiter->method('consume')->with(1)->willReturn($rateLimit);

        $factory = $this->createMock(RateLimiterFactoryInterface::class);
        $factory->method('create')->willReturn($limiter);

        return $factory;
    }
}
