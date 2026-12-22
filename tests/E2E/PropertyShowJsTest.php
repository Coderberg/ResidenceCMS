<?php

declare(strict_types=1);

namespace App\Tests\E2E;

use App\Tests\Helper\PantherTestHelper;
use Facebook\WebDriver\Exception\NoSuchElementException;
use Facebook\WebDriver\Exception\TimeoutException;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverKeys;
use Symfony\Component\Panther\PantherTestCase;

final class PropertyShowJsTest extends PantherTestCase
{
    use PantherTestHelper;

    /**
     * @throws NoSuchElementException
     * @throws TimeoutException
     */
    public function testCarouselLightboxMapAndBottomBar(): void
    {
        $client = self::createPantherClient();
        $this->logout($client);
        $client->request('GET', '/en/');
        $client->waitFor('.card-title a');
        $client->findElement(WebDriverBy::linkText('Beautiful villa for sale in Tampa'))->click();

        $client->waitFor('#carouselExampleIndicators');
        $this->assertSelectorExists('.carousel-item.active');

        $client->findElement(WebDriverBy::cssSelector('.carousel-control-next'))->click();
        $client->wait()->until(static fn (): bool => (bool) $client->executeScript(
            'return document.querySelectorAll(".carousel-item")[1].classList.contains("active");'
        ));

        $client->findElement(WebDriverBy::cssSelector('.carousel-item.active a[data-toggle="lightbox"]'))->click();
        $client->waitForVisibility('.ekko-lightbox, .modal.show');
        $this->assertSelectorExists('.ekko-lightbox, .modal.show img');
        $client->executeScript(
            'document.querySelector(".ekko-lightbox .btn-close, .modal.show [data-bs-dismiss=modal], .modal.show .btn-close")?.click();'
        );
        $client->getKeyboard()->pressKey(WebDriverKeys::ESCAPE);
        $client->waitForInvisibility('.ekko-lightbox, .modal.show');

        $client->waitFor('#map');
        $this->assertSame('280px', $client->executeScript('return document.getElementById("map").style.height;'));

        $client->waitFor('.bottom-bar');
        $this->assertSame('Call us', $client->executeScript(
            'return document.querySelector(".bottom-bar .btn-right").textContent.trim();'
        ));
        $this->assertSame('Email us', $client->executeScript(
            'return document.querySelector(".bottom-bar .btn-left").textContent.trim();'
        ));
    }
}
