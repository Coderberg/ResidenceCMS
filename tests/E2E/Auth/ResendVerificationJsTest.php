<?php

declare(strict_types=1);

namespace App\Tests\E2E\Auth;

use App\Tests\Helper\PantherTestHelper;
use Facebook\WebDriver\Exception\NoSuchElementException;
use Facebook\WebDriver\Exception\TimeoutException;
use Facebook\WebDriver\WebDriverBy;
use Symfony\Component\Panther\Client;
use Symfony\Component\Panther\PantherTestCase;

final class ResendVerificationJsTest extends PantherTestCase
{
    use PantherTestHelper;

    private const string USERNAME = 'e2eunverified';

    /**
     * @throws NoSuchElementException
     * @throws TimeoutException
     */
    public function testResendVerificationLinkAppearsAndSendsEmail(): void
    {
        $client = self::createPantherClient();
        $this->deleteUnverifiedUserIfPresent($client);
        $this->createUnverifiedUser($client);

        try {
            $this->login($client, self::USERNAME, self::USERNAME);
            $client->waitForVisibility('#resend');
            $this->assertSelectorTextContains('#resend', 'Resend Verification Link');

            $client->findElement(WebDriverBy::cssSelector('#resend'))->click();
            $this->waitForJQuery($client);
            $client->waitForVisibility('.bootbox.modal');
            $this->assertSelectorTextContains('.bootbox', 'Verification email has been sent to');
            $this->confirmBootbox($client);
            $client->waitForInvisibility('#resend');
        } finally {
            $this->deleteUnverifiedUserIfPresent($client);
        }
    }

    private function createUnverifiedUser(Client $client): void
    {
        $this->login($client, 'admin', 'admin');
        $crawler = $client->request('GET', '/en/admin/user/new');
        $client->waitFor('button.btn-primary');

        $form = $crawler->selectButton('Create user')->form([
            'user[profile][full_name]' => 'E2E Unverified',
            'user[username]' => self::USERNAME,
            'user[profile][phone]' => '000',
            'user[email]' => 'e2eunverified@example.com',
            'user[password]' => self::USERNAME,
        ]);
        $client->submit($form);
        $client->waitForElementToContain('table', self::USERNAME);
        $this->assertSelectorTextContains('table', self::USERNAME);
        $this->logout($client);
    }

    private function deleteUnverifiedUserIfPresent(Client $client): void
    {
        $this->login($client, 'admin', 'admin');
        $crawler = $client->request('GET', '/en/admin/user');
        $client->waitFor('table');
        $this->waitForJQuery($client);

        $row = $crawler->filter('tr')->reduce(
            static fn ($node): bool => str_contains($node->text(), self::USERNAME)
        );

        if (0 === $row->count()) {
            $this->logout($client);

            return;
        }

        $row->filter('[data-type="delete"]')->click();
        $this->preparePageReloadCheck($client);
        $this->confirmBootbox($client);
        $this->waitForPageReload($client);
        $client->waitForElementToNotContain('table', self::USERNAME);
        $this->assertSelectorTextNotContains('table', self::USERNAME);
        $this->logout($client);
    }
}
