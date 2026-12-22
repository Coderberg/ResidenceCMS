<?php

declare(strict_types=1);

namespace App\Tests\E2E\User;

use App\Tests\Helper\PantherTestHelper;
use App\Tests\Helper\WebTestHelper;
use Coderberg\GoogleAuthenticator;
use Facebook\WebDriver\Exception\NoSuchElementException;
use Facebook\WebDriver\Exception\TimeoutException;
use Facebook\WebDriver\WebDriverBy;
use Symfony\Component\Panther\Client;
use Symfony\Component\Panther\DomCrawler\Crawler;
use Symfony\Component\Panther\PantherTestCase;

final class GoogleAuthenticatorTest extends PantherTestCase
{
    use PantherTestHelper;
    use WebTestHelper;

    private const string PRIMARY_BUTTON = '.btn-primary';

    private const string HOMEPAGE_TITLE = 'Popular Listing';

    private static string $secret = 'initial';

    /**
     * @throws NoSuchElementException
     * @throws TimeoutException
     */
    public function testEnableAuthenticatorWithoutCodeMarksFieldInvalid(): void
    {
        $client = self::createPantherClient();
        $this->readSecret($client);

        $client->findElement(WebDriverBy::cssSelector('#enable2fa'))->click();
        $client->wait()->until(static fn (): bool => (bool) $client->executeScript(
            'return document.querySelector("#authentication_code").classList.contains("is-invalid");'
        ));

        $this->assertSelectorExists('#authentication_code.is-invalid');
        $this->logout($client);
        $this->assertSelectorTextContains('.h3', self::HOMEPAGE_TITLE);
    }

    /**
     * @throws NoSuchElementException
     * @throws TimeoutException
     * @throws \Exception
     */
    public function testSetUpAuthenticatorWithWrongOneTimePassword(): void
    {
        $client = self::createPantherClient();
        $crawler = $this->readSecret($client);

        // Enter wrong one time password
        $crawler->filter('#generate_google_auth_secret')->form([
            'authentication_code' => random_int(100000, 999999),
        ]);
        $crawler->filter('#enable2fa')->click();
        $client->waitForVisibility('#twoFactorAuthErrorMessage');

        $this->assertSame(
            'The Google Authenticator code is incorrect or has expired',
            $crawler->filter('#twoFactorAuthErrorMessage')->text()
        );

        // Log Out
        $this->logout($client);
        $this->assertSelectorTextContains('.h3', self::HOMEPAGE_TITLE);
    }

    /**
     * @throws NoSuchElementException
     * @throws TimeoutException
     */
    public function testSetUpAuthenticator(): void
    {
        $client = self::createPantherClient();
        $crawler = $this->readSecret($client);

        // Enter correct one time password
        $crawler->filter('#generate_google_auth_secret')->form([
            'authentication_code' => $this->generateOneTimePassword(),
        ]);
        $crawler->filter('#enable2fa')->click();
        $client->waitForVisibility('.alert-success');

        // Log Out
        $this->logout($client);
        $this->assertSelectorTextContains('.h3', self::HOMEPAGE_TITLE);
    }

    /**
     * @throws NoSuchElementException
     * @throws TimeoutException
     * @throws \Exception
     */
    public function testDisableAuthenticator(): void
    {
        $client = self::createPantherClient();

        // Clear any leftover session from a previous test, then open the login form
        $this->logout($client);
        $client->request('GET', '/en/login');
        $crawler = $client->waitForVisibility('[name="login_form"]');

        // Enter credentials
        $crawler->filter('[name="login_form"]')->form([
            'login_form[username]' => 'user',
            'login_form[password]' => 'user',
        ]);
        $crawler->filter(self::PRIMARY_BUTTON)->click();

        // Try wrong one time password
        $crawler = $client->waitFor('#_auth_code');
        $crawler->filter('#otp')->form([
            '_auth_code' => random_int(100000, 999999),
        ]);
        $crawler->filter(self::PRIMARY_BUTTON)->click();
        $this->assertSelectorTextContains('.card-header', 'Google Authenticator code');

        $crawler = $client->waitForVisibility('#otp');

        // Enter valid one time password
        $crawler->filter('#otp')->form([
            '_auth_code' => $this->generateOneTimePassword(),
        ]);

        $crawler->filter(self::PRIMARY_BUTTON)->click();
        $client->waitFor('h3');
        $this->assertSelectorTextContains('h3', 'My properties');

        // Go to the Security page and disable Google Authenticator
        $client->request('GET', '/en/user/security');
        $client->waitFor('#setUpAuthenticatorButton');

        // Open the modal window
        $client->findElement(WebDriverBy::cssSelector('#setUpAuthenticatorButton'))->click();
        $crawler = $client->waitForVisibility('#disable2fa');

        $crawler->filter('#disable2fa')->click();
        $client->waitForVisibility('.alert-success');

        // Log Out
        $this->logout($client);
        $this->assertSelectorTextContains('.h3', self::HOMEPAGE_TITLE);
    }

    /**
     * @throws NoSuchElementException
     * @throws TimeoutException
     */
    private function readSecret(Client $client): Crawler
    {
        // Log In as a User
        $this->login($client, 'user', 'user');
        $client->waitFor('h3');
        // Prefer direct navigation over clickLink — post-login DOM can still be settling
        $client->request('GET', '/en/user/security');
        $client->waitFor('#setUpAuthenticatorButton');

        // Open the modal window (jQuery handler fetches the secret via AJAX)
        $client->findElement(WebDriverBy::cssSelector('#setUpAuthenticatorButton'))->click();
        // #generatedSecret exists empty in the DOM; wait for the QR image which appears after AJAX
        $crawler = $client->waitFor('#generatedQrCode img');
        $secret = mb_trim($crawler->filter('#generatedSecret')->text());
        $this->assertSame(52, mb_strlen($secret));

        self::$secret = $secret;

        return $crawler;
    }

    private function generateOneTimePassword(): string
    {
        $ga = new GoogleAuthenticator();

        $oneTimePassword = $ga->getCode(self::$secret);

        $this->assertSame(6, mb_strlen($oneTimePassword));

        return $oneTimePassword;
    }
}
