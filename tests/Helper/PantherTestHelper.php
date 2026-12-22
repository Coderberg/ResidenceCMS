<?php

declare(strict_types=1);

namespace App\Tests\Helper;

use Facebook\WebDriver\Exception\WebDriverException;
use Facebook\WebDriver\WebDriverBy;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Panther\Client as PantherClient;

trait PantherTestHelper
{
    public function login(PantherClient $client, string $username, string $password): Crawler
    {
        // Logged-in users are redirected away from /login, so clear any leftover session first.
        // Panther reuses one browser across tests; a failed earlier test can skip logout.
        $this->logout($client);

        $client->request('GET', '/en/login');
        $crawler = $client->waitFor('button.btn-primary');
        $form = $crawler->selectButton('Sign in')->form([
            'login_form[username]' => $username,
            'login_form[password]' => $password,
        ]);

        $client->submit($form);

        // Return a fresh crawler after navigation completes
        return $client->getCrawler();
    }

    public function logout(PantherClient $client): void
    {
        $client->request('GET', '/en/logout');
    }

    public function waitForJQuery(PantherClient $client): void
    {
        $client->wait()->until(static function () use ($client): bool {
            try {
                return true === $client->executeScript(
                    'return document.readyState === "complete" && !!window.jQuery && 0 === jQuery.active;'
                );
            } catch (WebDriverException) {
                return false;
            }
        });
    }

    /**
     * Remember the current document so a later full reload can be detected.
     */
    public function preparePageReloadCheck(PantherClient $client): void
    {
        $client->executeScript('window.__pantherReloadMarker = true;');
    }

    /**
     * Wait until the marked document is gone and the next document is ready.
     */
    public function waitForPageReload(PantherClient $client): void
    {
        $client->wait()->until(static function () use ($client): bool {
            try {
                return true === $client->executeScript(
                    'return typeof window.__pantherReloadMarker === "undefined" && document.readyState === "complete";'
                );
            } catch (WebDriverException) {
                return false;
            }
        });

        $this->waitForJQuery($client);
    }

    public function selectByVisibleText(PantherClient $client, string $selector, string $text): void
    {
        $client->executeScript(\sprintf(
            'const select = document.querySelector(%s);
            const option = Array.from(select.options).find((item) => item.text.trim() === %s);
            if (!option) { throw new Error("Option not found: " + %s); }
            select.value = option.value;
            select.dispatchEvent(new Event("change", { bubbles: true }));
            if (window.jQuery) { window.jQuery(select).trigger("change"); }',
            json_encode($selector, \JSON_THROW_ON_ERROR),
            json_encode($text, \JSON_THROW_ON_ERROR),
            json_encode($text, \JSON_THROW_ON_ERROR),
        ));
    }

    public function typeInto(PantherClient $client, string $selector, string $value): void
    {
        $element = $client->findElement(WebDriverBy::cssSelector($selector));
        $element->clear();
        $element->sendKeys($value);
    }

    public function uploadToDropzone(PantherClient $client, string $absolutePath, int $index = 0): void
    {
        $client->waitFor('.dz-hidden-input');
        $inputs = $client->findElements(WebDriverBy::cssSelector('.dz-hidden-input'));
        $inputs[$index]->sendKeys($absolutePath);
    }

    public function confirmBootbox(PantherClient $client): void
    {
        $client->waitForVisibility('.bootbox.modal');
        $client->waitForVisibility('.bootbox .btn-danger, .bootbox .btn-primary');
        $client->findElement(WebDriverBy::cssSelector('.bootbox .btn-danger, .bootbox .btn-primary'))->click();
        $client->waitForInvisibility('.bootbox.modal');
    }

    public function cancelBootbox(PantherClient $client): void
    {
        $client->waitForVisibility('.bootbox.modal');
        $client->waitForVisibility('.bootbox .btn-light, .bootbox .bootbox-cancel');
        $client->findElement(WebDriverBy::cssSelector('.bootbox .btn-light, .bootbox .bootbox-cancel'))->click();
        $client->waitForInvisibility('.bootbox.modal');
    }

    public function fixtureFile(string $relativePath): string
    {
        $path = realpath(\dirname(__DIR__, 2).'/public/'.$relativePath);
        if (false === $path) {
            throw new \RuntimeException(\sprintf('Fixture file "%s" was not found.', $relativePath));
        }

        return $path;
    }
}
