<?php

declare(strict_types=1);

namespace App\Tests\E2E\User;

use App\Tests\Helper\PantherTestHelper;
use App\Tests\Helper\WebTestHelper;
use Facebook\WebDriver\Exception\NoSuchElementException;
use Facebook\WebDriver\Exception\TimeoutException;
use Facebook\WebDriver\WebDriverBy;
use Symfony\Component\Panther\PantherTestCase;

final class PasswordChangeTest extends PantherTestCase
{
    use PantherTestHelper;
    use WebTestHelper;

    private const string TEMP_PASSWORD = '123changePassword';

    /**
     * @throws NoSuchElementException
     * @throws TimeoutException
     */
    public function testPasswordValidationDisablesSubmitUntilRulesPass(): void
    {
        $client = self::createPantherClient();
        $this->login($client, 'user', 'user');
        $client->request('GET', '/en/user/security');
        $client->waitFor('[data-bs-target="#changePassword"]');

        $client->findElement(WebDriverBy::cssSelector('[data-bs-target="#changePassword"]'))->click();
        $client->waitForVisibility('#passwordForm');

        $this->typeInto($client, '#password1', 'short');
        $this->assertFalse($client->findElement(WebDriverBy::cssSelector('#password2'))->isEnabled());
        $this->assertFalse($client->findElement(WebDriverBy::cssSelector('#savePassword'))->isEnabled());
        $this->assertSelectorExists('[id="10char"].fa-times');

        $this->typeInto($client, '#password1', self::TEMP_PASSWORD);
        $client->waitForEnabled('#password2');
        $this->assertSelectorExists('[id="10char"].fa-check');
        $this->assertSelectorExists('#uppercase.fa-check');
        $this->assertSelectorExists('#lowercase.fa-check');
        $this->assertSelectorExists('#numbers.fa-check');
        $this->assertFalse($client->findElement(WebDriverBy::cssSelector('#savePassword'))->isEnabled());

        $this->typeInto($client, '#password2', 'does-not-match');
        $this->assertSelectorExists('#match.fa-times');
        $this->assertFalse($client->findElement(WebDriverBy::cssSelector('#savePassword'))->isEnabled());

        $this->typeInto($client, '#password2', self::TEMP_PASSWORD);
        $client->waitForEnabled('#savePassword');
        $this->assertSelectorExists('#match.fa-check');

        $client->findElement(WebDriverBy::cssSelector('#changePassword .btn-close'))->click();
        $client->waitForInvisibility('#passwordForm');
        $client->findElement(WebDriverBy::cssSelector('[data-bs-target="#changePassword"]'))->click();
        $client->waitForVisibility('#passwordForm');
        $this->assertSame('', $client->findElement(WebDriverBy::cssSelector('#password1'))->getAttribute('value'));
        $this->assertFalse($client->findElement(WebDriverBy::cssSelector('#savePassword'))->isEnabled());
    }

    /**
     * @throws NoSuchElementException
     * @throws TimeoutException
     */
    public function testPasswordChange(): void
    {
        // Log In as a User
        $client = self::createPantherClient();
        $this->login($client, 'user', 'user');
        $client->waitFor('h3');
        $client->request('GET', '/en/user/security');
        $client->waitFor('[data-bs-target="#changePassword"]');

        // Open the modal window
        $client->findElement(WebDriverBy::cssSelector('[data-bs-target="#changePassword"]'))->click();
        $crawler = $client->waitForVisibility('#passwordForm');

        // Fill password
        $crawler->filter('#passwordForm')->form([
            'password1' => self::TEMP_PASSWORD,
        ]);

        $crawler = $client->waitForEnabled('#password2');
        $crawler->filter('#passwordForm')->form([
            'password1' => self::TEMP_PASSWORD,
            'password2' => self::TEMP_PASSWORD,
        ]);

        // Submit the form
        $crawler = $client->waitForEnabled('#savePassword');
        $crawler->filter('#savePassword')->click();
        $client->waitFor('.alert-success');

        // Log Out
        $this->logout($client);
        $this->assertSelectorTextContains('.h3', 'Popular Listing');
    }

    public function testChangePasswordBack(): void
    {
        $this->restoreUserPassword($this);
        $this->assertResponseRedirects();
    }
}
