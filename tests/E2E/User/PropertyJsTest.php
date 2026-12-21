<?php

declare(strict_types=1);

namespace App\Tests\E2E\User;

use App\Tests\Helper\PantherTestHelper;
use Facebook\WebDriver\Exception\NoSuchElementException;
use Facebook\WebDriver\Exception\TimeoutException;
use Facebook\WebDriver\WebDriverBy;
use Symfony\Component\Panther\Client;
use Symfony\Component\Panther\PantherTestCase;

final class PropertyJsTest extends PantherTestCase
{
    use PantherTestHelper;

    /**
     * @throws NoSuchElementException
     * @throws TimeoutException
     */
    public function testSidebarHighlightsCurrentSection(): void
    {
        $client = self::createPantherClient();
        $this->login($client, 'user', 'user');
        $client->request('GET', '/en/user/profile');
        $client->waitFor('.list-group-item-action');

        $this->assertSelectorExists('.list-group-item-action.active');
        $this->assertStringContainsString(
            'My Profile',
            (string) $client->executeScript('return document.querySelector(".list-group-item-action.active").textContent;')
        );
    }

    /**
     * @throws NoSuchElementException
     * @throws TimeoutException
     */
    public function testUnpublishAndPublishProperty(): void
    {
        $client = self::createPantherClient();
        $this->login($client, 'user', 'user');
        $client->request('GET', '/en/user/property');
        $client->waitFor('.js-counter');
        $this->assertSelectorTextContains('.js-counter', '2');

        try {
            $client->findElement(WebDriverBy::cssSelector('.btn-outline-secondary'))->click();
            $this->waitForJQuery($client);
            $client->waitForElementToContain('.js-counter', '1');
            $client->wait()->until(static fn (): bool => 1 === (int) $client->executeScript(
                'return Array.from(document.querySelectorAll(".card-title")).filter((el) => el.offsetParent !== null).length;'
            ));
            $this->assertSame(1, (int) $client->executeScript(
                'return Array.from(document.querySelectorAll(".card-title")).filter((el) => el.offsetParent !== null).length;'
            ));

            $client->request('GET', '/en/user/property?state=unpublished');
            $client->waitFor('.btn-outline-secondary');
            $client->findElement(WebDriverBy::cssSelector('.btn-outline-secondary'))->click();
            $this->waitForJQuery($client);
            $client->waitForElementToContain('.js-counter', '0');
        } finally {
            $this->republishUserProperties($client);
        }

        $client->request('GET', '/en/user/property');
        $client->waitFor('.js-counter');
        $this->assertSelectorTextContains('.js-counter', '2');
    }

    /**
     * @throws NoSuchElementException
     * @throws TimeoutException
     */
    public function testPropertyFormLoadsCityCascadeSelect2AndEditor(): void
    {
        $client = self::createPantherClient();
        $this->login($client, 'user', 'user');
        $client->request('GET', '/en/user/property/new');
        $client->waitFor('#property_city');

        $client->waitFor('.select2-container');
        $this->assertSelectorExists('.select2-container');

        $client->waitFor('.note-editor');
        $this->assertSelectorExists('.note-editor');

        $this->selectByVisibleText($client, '#property_city', 'Tampa');
        $this->waitForJQuery($client);
        $client->wait()->until(static fn (): bool => str_contains(
            (string) $client->executeScript('return document.querySelector("#property_district").innerText;'),
            'South Tampa'
        ));

        $districts = (string) $client->executeScript('return document.querySelector("#property_district").innerText;');
        $neighborhoods = (string) $client->executeScript('return document.querySelector("#property_neighborhood").innerText;');

        $this->assertStringContainsString('South Tampa', $districts);
        $this->assertStringContainsString('Ballast Point', $neighborhoods);
        $this->assertStringContainsString('Culbreath Isles', $neighborhoods);
    }

    private function republishUserProperties(Client $client): void
    {
        $client->request('GET', '/en/user/property?state=unpublished');
        $buttons = $client->getCrawler()->filter('.btn-outline-secondary');
        $count = $buttons->count();

        for ($i = 0; $i < $count; ++$i) {
            $client->request('GET', '/en/user/property?state=unpublished');
            if (0 === $client->getCrawler()->filter('.btn-outline-secondary')->count()) {
                break;
            }
            $client->findElement(WebDriverBy::cssSelector('.btn-outline-secondary'))->click();
            $this->waitForJQuery($client);
        }
    }
}
