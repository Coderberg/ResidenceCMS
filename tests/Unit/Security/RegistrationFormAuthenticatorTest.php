<?php

declare(strict_types=1);

namespace App\Tests\Unit\Security;

use App\Security\RegistrationFormAuthenticator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\SecurityRequestAttributes;

final class RegistrationFormAuthenticatorTest extends TestCase
{
    public function testSupportsAlwaysReturnsFalse(): void
    {
        $authenticator = new RegistrationFormAuthenticator($this->createMock(UrlGeneratorInterface::class));

        $this->assertFalse($authenticator->supports(Request::create('/en/register', Request::METHOD_POST)));
    }

    public function testAuthenticateBuildsPassportAndStoresLastUsername(): void
    {
        $authenticator = new RegistrationFormAuthenticator($this->createMock(UrlGeneratorInterface::class));
        $request = Request::create('/en/register', Request::METHOD_POST, [
            'registration_form' => [
                'username' => 'jane',
                'password' => 'secret-password',
                '_token' => 'csrf-token',
            ],
        ]);
        $request->setSession(new Session(new MockArraySessionStorage()));

        $passport = $authenticator->authenticate($request);

        $this->assertSame('jane', $request->getSession()->get(SecurityRequestAttributes::LAST_USERNAME));
        $this->assertSame('jane', $passport->getBadge(UserBadge::class)->getUserIdentifier());
        $this->assertInstanceOf(PasswordCredentials::class, $passport->getBadge(PasswordCredentials::class));
    }

    public function testOnAuthenticationSuccessRedirectsToUserProperty(): void
    {
        $urlGenerator = $this->createMock(UrlGeneratorInterface::class);
        $urlGenerator->expects($this->once())
            ->method('generate')
            ->with('user_property')
            ->willReturn('/en/user/property');

        $authenticator = new RegistrationFormAuthenticator($urlGenerator);
        $response = $authenticator->onAuthenticationSuccess(
            Request::create('/en/register', Request::METHOD_POST),
            $this->createMock(TokenInterface::class),
            'main'
        );

        $this->assertTrue($response->isRedirect('/en/user/property'));
    }

    public function testOnAuthenticationFailureRedirectsToLogin(): void
    {
        $urlGenerator = $this->createMock(UrlGeneratorInterface::class);
        $urlGenerator->expects($this->once())
            ->method('generate')
            ->with('security_login')
            ->willReturn('/en/login');

        $authenticator = new RegistrationFormAuthenticator($urlGenerator);
        $response = $authenticator->onAuthenticationFailure(
            Request::create('/en/register', Request::METHOD_POST),
            new AuthenticationException()
        );

        $this->assertTrue($response->isRedirect('/en/login'));
    }
}
