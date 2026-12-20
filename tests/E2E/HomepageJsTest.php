<?php

declare(strict_types=1);

namespace App\Tests\E2E;

use App\Tests\Helper\PantherTestHelper;
use Facebook\WebDriver\Exception\NoSuchElementException;
use Facebook\WebDriver\Exception\TimeoutException;
use Facebook\WebDriver\WebDriverBy;
use Symfony\Component\Panther\PantherTestCase;

final class HomepageJsTest extends PantherTestCase
{
    use PantherTestHelper;

    /**
     * @throws NoSuchElementException
     * @throws TimeoutException
     */
    public function testSearchFormFiltersProperties(): void
    {
        $client = self::createPantherClient();
        $this->logout($client);
        $client->request('GET', '/en/');
        $client->waitFor('select[name="city"]');

        $this->selectByVisibleText($client, 'select[name="city"]', 'Miami');
        $client->findElement(WebDriverBy::cssSelector('.search_form button'))->click();

        $client->wait()->until(static fn (): bool => str_contains($client->getCurrentURL(), 'city='));
        $client->wait()->until(static fn (): bool => (int) $client->executeScript(
            'return document.querySelectorAll(".card-title").length;'
        ) > 0);
        $this->assertGreaterThan(0, (int) $client->executeScript(
            'return document.querySelectorAll(".card-title").length;'
        ));
        $this->assertStringContainsString(
            'Miami',
            (string) $client->executeScript('return document.body.innerText;')
        );
    }

    /**
     * @throws NoSuchElementException
     * @throws TimeoutException
     */
    public function testPaginationLinkOpensSecondPage(): void
    {
        $client = self::createPantherClient();
        $this->logout($client);
        $crawler = $client->request('GET', '/en/');
        $client->waitFor('.pagination');

        $crawler->filter('.pagination a')->selectLink('2')->click();
        $client->wait()->until(static fn (): bool => str_contains($client->getCurrentURL(), 'page=2'));
        $client->wait()->until(static fn (): bool => 1 === (int) $client->executeScript(
            'return document.querySelectorAll(".card-title").length;'
        ));

        $this->assertSame(1, (int) $client->executeScript(
            'return document.querySelectorAll(".card-title").length;'
        ));
    }

    /**
     * @throws NoSuchElementException
     * @throws TimeoutException
     */
    public function testLocaleSwitcherChangesLanguage(): void
    {
        $client = self::createPantherClient();
        $this->logout($client);
        $client->request('GET', '/en/');
        $client->waitFor('#dropdown-language');

        $client->findElement(WebDriverBy::cssSelector('#dropdown-language'))->click();
        $client->waitForVisibility('.dropdown-menu.show a.dropdown-item');
        $client->findElement(WebDriverBy::cssSelector('.dropdown-menu.show a.dropdown-item[href="/bg/"]'))->click();

        $client->waitFor('.navbar-nav .nav-link');
        $this->assertStringContainsString('/bg', $client->getCurrentURL());
        $this->assertSelectorTextContains('.navbar', 'Начало');
    }

    /**
     * @throws NoSuchElementException
     * @throws TimeoutException
     */
    public function testMapViewInitializesMapContainer(): void
    {
        $client = self::createPantherClient();
        $this->logout($client);
        $client->request('GET', '/en/');
        $client->waitFor('a[href$="/map"]');
        $client->findElement(WebDriverBy::cssSelector('a[href$="/map"]'))->click();
        $client->waitFor('#map');

        $height = $client->executeScript('return document.getElementById("map").style.height;');
        $minHeight = $client->executeScript('return document.getElementById("map").style.minHeight;');

        $this->assertSame('85vh', $height);
        $this->assertSame('400px', $minHeight);
        $this->assertPageTitleSame('All properties on the map');
    }

    /**
     * @throws NoSuchElementException
     * @throws TimeoutException
     */
    public function testLazyloadReplacesPlaceholderImages(): void
    {
        $client = self::createPantherClient();
        $this->logout($client);
        $client->request('GET', '/en/');
        $client->waitFor('img.lazyload, img.lazyloaded');

        $client->wait()->until(static fn (): bool => (int) $client->executeScript(
            'return document.querySelectorAll("img.lazyloaded, img[src*=\"/uploads/images/\"]").length;'
        ) > 0);

        $loaded = (int) $client->executeScript(
            'return document.querySelectorAll("img.lazyloaded, img[src*=\"/uploads/images/\"]").length;'
        );
        $this->assertGreaterThan(0, $loaded);
    }
}
