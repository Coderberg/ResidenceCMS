<?php

declare(strict_types=1);

namespace App\Tests\E2E\Admin;

use App\Tests\Helper\PantherTestHelper;
use Facebook\WebDriver\Exception\NoSuchElementException;
use Facebook\WebDriver\Exception\TimeoutException;
use Facebook\WebDriver\WebDriverBy;
use Symfony\Component\Panther\Client;
use Symfony\Component\Panther\PantherTestCase;

final class AdminJsTest extends PantherTestCase
{
    use PantherTestHelper;

    private const string CATEGORY_NAME = 'E2E JS Category';

    /**
     * @throws NoSuchElementException
     * @throws TimeoutException
     */
    public function testSidebarToggleAndPropertyFilters(): void
    {
        $client = self::createPantherClient();
        $this->login($client, 'admin', 'admin');
        $client->request('GET', '/en/admin');
        $client->waitFor('#sidebarToggle');

        $client->findElement(WebDriverBy::cssSelector('#sidebarToggle'))->click();
        $client->wait()->until(static fn (): bool => (bool) $client->executeScript('return document.body.classList.contains("sidebar-toggled");'));
        $this->assertSame('true', $client->executeScript('return document.cookie.includes("sidebar-toggled=true") ? "true" : "false";'));

        $client->findElement(WebDriverBy::cssSelector('#sidebarToggle'))->click();
        $client->wait()->until(static fn (): bool => false === $client->executeScript('return document.body.classList.contains("sidebar-toggled");'));

        $client->request('GET', '/en/admin/property');
        $client->waitFor('#state');
        $this->selectByVisibleText($client, '#state', 'Private');
        $client->wait()->until(static fn (): bool => str_contains($client->getCurrentURL(), 'state=private'));
        $this->assertStringContainsString('sort_by=', $client->getCurrentURL());
    }

    /**
     * @throws NoSuchElementException
     * @throws TimeoutException
     */
    public function testSluggerAndBootboxDelete(): void
    {
        $client = self::createPantherClient();
        $this->login($client, 'admin', 'admin');
        $this->deleteCategoryIfPresent($client);

        $client->request('GET', '/en/admin/category/new');
        $client->waitFor('#category_name');
        $this->typeInto($client, '#category_name', self::CATEGORY_NAME);
        $client->wait()->until(static fn (): bool => 'e2e-js-category' === $client->executeScript('return document.querySelector("#category_slug").value;'));

        $client->findElement(WebDriverBy::cssSelector('button.btn-primary'))->click();
        $client->waitForElementToContain('table', self::CATEGORY_NAME);
        $this->assertSelectorTextContains('table', self::CATEGORY_NAME);

        try {
            $this->clickCategoryDelete($client);
            $this->cancelBootbox($client);
            $this->assertSelectorTextContains('table', self::CATEGORY_NAME);

            $this->clickCategoryDelete($client);
            $this->preparePageReloadCheck($client);
            $this->confirmBootbox($client);
            $this->waitForPageReload($client);
            $client->waitForElementToNotContain('table', self::CATEGORY_NAME);
            $this->assertSelectorTextNotContains('table', self::CATEGORY_NAME);
        } finally {
            $this->deleteCategoryIfPresent($client);
        }
    }

    /**
     * @throws NoSuchElementException
     * @throws TimeoutException
     */
    public function testMenuSortingButtonsPersistOrder(): void
    {
        $client = self::createPantherClient();
        $this->login($client, 'admin', 'admin');
        $crawler = $client->request('GET', '/en/admin/menu');
        $client->waitFor('.js-down-one');

        $originalFirst = $crawler->filter('tbody tr')->first()->filter('td')->first()->text();
        $originalSecond = $crawler->filter('tbody tr')->eq(1)->filter('td')->first()->text();

        $client->findElement(WebDriverBy::cssSelector('.js-down-one'))->click();
        $this->waitForJQuery($client);
        $this->assertSame(
            $originalSecond,
            $client->getCrawler()->filter('tbody tr')->first()->filter('td')->first()->text()
        );

        $client->request('GET', '/en/admin/menu');
        $client->waitFor('.js-down-one');
        $this->assertSame(
            $originalSecond,
            $client->getCrawler()->filter('tbody tr')->first()->filter('td')->first()->text()
        );

        $client->findElement(WebDriverBy::cssSelector('.js-down-one'))->click();
        $this->waitForJQuery($client);
        $client->request('GET', '/en/admin/menu');
        $client->waitFor('tbody tr');
        $this->assertSame(
            $originalFirst,
            $client->getCrawler()->filter('tbody tr')->first()->filter('td')->first()->text()
        );
    }

    /**
     * @throws NoSuchElementException
     * @throws TimeoutException
     */
    public function testPageFormTogglesContactEmailAndLoadsEditor(): void
    {
        $client = self::createPantherClient();
        $this->login($client, 'admin', 'admin');
        $client->request('GET', '/en/admin/page/new');
        $client->waitFor('#page_title');

        $client->waitFor('.note-editor');
        $this->assertSelectorExists('.note-editor');

        $this->typeInto($client, '#page_title', 'E2E Page Title');
        $client->wait()->until(static fn (): bool => 'e2e-page-title' === $client->executeScript('return document.querySelector("#page_slug").value;'));

        $this->assertFalse($client->findElement(WebDriverBy::cssSelector('#email-address'))->isDisplayed());
        $client->findElement(WebDriverBy::cssSelector('label[for="page_add_contact_form"]'))->click();
        $client->waitForVisibility('#email-address');
        $this->assertTrue($client->findElement(WebDriverBy::cssSelector('#page_contact_email_address'))->isDisplayed());
    }

    /**
     * @throws NoSuchElementException
     * @throws TimeoutException
     */
    public function testHeaderDropzoneUploadsAndDeletesLogo(): void
    {
        $client = self::createPantherClient();
        $this->login($client, 'admin', 'admin');
        $client->request('GET', '/en/admin/settings/header');
        $client->waitFor('.js-photo-dropzone, .remove-logo_image');
        $this->waitForJQuery($client);

        if ($client->getCrawler()->filter('.remove-logo_image')->count() > 0) {
            $this->preparePageReloadCheck($client);
            $client->findElement(WebDriverBy::cssSelector('.remove-logo_image'))->click();
            $this->confirmBootbox($client);
            $this->waitForPageReload($client);
            $client->waitFor('.dz-hidden-input');
        }

        $this->preparePageReloadCheck($client);
        $this->uploadToDropzone($client, $this->fixtureFile('images/logo-square.png'), 0);
        // Dropzone reloads the page after the queue completes.
        $this->waitForPageReload($client);
        $client->waitFor('.remove-logo_image');
        $this->assertSelectorExists('.remove-logo_image');

        $this->preparePageReloadCheck($client);
        $client->findElement(WebDriverBy::cssSelector('.remove-logo_image'))->click();
        $this->confirmBootbox($client);
        $this->waitForPageReload($client);
        $client->waitFor('.dz-hidden-input');
        $this->assertSelectorExists('.js-photo-dropzone, .dz-hidden-input');
    }

    private function categoryRow(Client $client): \Symfony\Component\DomCrawler\Crawler
    {
        return $client->getCrawler()->filter('tr')->reduce(
            static fn ($node): bool => str_contains($node->text(), self::CATEGORY_NAME)
        );
    }

    private function clickCategoryDelete(Client $client): void
    {
        $client->waitFor('table');
        $this->waitForJQuery($client);
        $this->categoryRow($client)->filter('[data-type="delete"]')->click();
    }

    private function deleteCategoryIfPresent(Client $client): void
    {
        $client->request('GET', '/en/admin/category');
        $client->waitFor('table');
        $this->waitForJQuery($client);

        if (0 === $this->categoryRow($client)->count()) {
            return;
        }

        $this->categoryRow($client)->filter('[data-type="delete"]')->click();
        $this->preparePageReloadCheck($client);
        $this->confirmBootbox($client);
        $this->waitForPageReload($client);
        $client->waitForElementToNotContain('table', self::CATEGORY_NAME);
    }
}
