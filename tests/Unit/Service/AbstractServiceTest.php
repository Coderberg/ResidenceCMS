<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Service\AbstractService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class AbstractServiceTest extends TestCase
{
    public function testConstructorRequiresFlashBagSession(): void
    {
        $requestStack = $this->createMock(RequestStack::class);
        $requestStack->method('getSession')->willReturn($this->createMock(SessionInterface::class));

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Session must implement FlashBagAwareSessionInterface.');

        new AbstractServiceStub(
            $this->createMock(CsrfTokenManagerInterface::class),
            $requestStack,
        );
    }
}

final class AbstractServiceStub extends AbstractService
{
}
