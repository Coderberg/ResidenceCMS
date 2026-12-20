<?php

declare(strict_types=1);

namespace App\Tests\Integration\Controller\Auth\TwoFactor;

use App\Controller\Auth\TwoFactor\EnterAuthCodeController;
use App\Repository\SettingsRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

final class EnterAuthCodeControllerTest extends KernelTestCase
{
    /**
     * @throws SyntaxError
     * @throws RuntimeError
     * @throws LoaderError
     */
    public function testRenderFormReturnsTwigContent(): void
    {
        self::bootKernel();

        $request = Request::create('/en/2fa');
        $request->setLocale('en');

        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with(
                'auth/two_factor/two_factor_form.html.twig',
                $this->callback(static fn (array $vars): bool => 'noindex' === $vars['robots']
                        && isset($vars['site']['name'], $vars['site']['menu']))
            )
            ->willReturn('<form>Google Authenticator <input id="_auth_code"></form>');

        $controller = new EnterAuthCodeController(
            $twig,
            self::getContainer()->get(SettingsRepository::class),
            self::getContainer()->get('doctrine'),
        );

        $response = $controller->renderForm($request, []);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode(), (string) $response->getContent());
        $this->assertStringContainsString('_auth_code', (string) $response->getContent());
        $this->assertStringContainsString('Google Authenticator', (string) $response->getContent());
    }

    public function testSiteReturnsSettingsAndMenu(): void
    {
        self::bootKernel();

        $request = Request::create('/en/2fa');
        $request->setLocale('en');

        /** @var EnterAuthCodeController $controller */
        $controller = self::getContainer()->get(EnterAuthCodeController::class);

        $site = $controller->site($request);

        $this->assertArrayHasKey('name', $site);
        $this->assertArrayHasKey('menu', $site);
    }
}
