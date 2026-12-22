<?php

declare(strict_types=1);

namespace App\Tests\E2E\User;

use App\Tests\Helper\PantherTestHelper;
use Facebook\WebDriver\Exception\NoSuchElementException;
use Facebook\WebDriver\Exception\TimeoutException;
use Facebook\WebDriver\Exception\WebDriverException;
use Symfony\Component\Panther\Client;
use Symfony\Component\Panther\PantherTestCase;

final class PhotoJsTest extends PantherTestCase
{
    use PantherTestHelper;

    /**
     * @throws NoSuchElementException
     * @throws TimeoutException
     */
    public function testDropzoneUploadReorderAndDeletePhoto(): void
    {
        $client = self::createPantherClient();
        $this->login($client, 'user', 'user');
        $photoPage = $this->openUserPhotoPage($client);

        $initialIds = $this->photoIds($client);
        $this->preparePageReloadCheck($client);
        $this->uploadToDropzone($client, $this->fixtureFile('images/bg.jpg'));
        // Dropzone reloads the page after the queue completes.
        $this->waitForPageReload($client);
        $this->waitForPhotoManagerReady($client);

        $uploadedIds = $this->photoIds($client);
        $newIds = array_values(array_diff($uploadedIds, $initialIds));
        $this->assertCount(1, $newIds);

        $client->executeScript(\sprintf(
            'window.jQuery("#%s [data-type=delete]").trigger("click");',
            $newIds[0]
        ));
        $this->cancelBootbox($client);
        $this->assertSame($uploadedIds, $this->photoIds($client));

        $this->preparePageReloadCheck($client);
        $client->executeScript(\sprintf(
            'window.jQuery("#%s [data-type=delete]").trigger("click");',
            $newIds[0]
        ));
        $this->confirmBootbox($client);
        $this->waitForPageReload($client);
        $this->waitForPhotoManagerReady($client);
        $this->assertSame($initialIds, $this->photoIds($client));

        $firstPhotoId = $initialIds[0];
        $this->enterPhotoReorderMode($client);
        $this->assertStringContainsString(
            'Save reordering',
            (string) $client->executeScript('return document.querySelector(".btn-reorder").textContent;')
        );

        $client->executeScript(
            'const list = document.querySelector(".reorder-ul");
            list.appendChild(list.firstElementChild);'
        );
        $this->savePhotoOrder($client);
        $this->assertNotSame($firstPhotoId, $this->photoIds($client)[0]);

        $this->enterPhotoReorderMode($client);
        $client->executeScript(
            'const list = document.querySelector(".reorder-ul");
            list.insertBefore(list.lastElementChild, list.firstElementChild);'
        );
        $this->savePhotoOrder($client);
        $this->assertSame($initialIds, $this->photoIds($client));
        $this->assertNotSame('', $photoPage);
    }

    private function openUserPhotoPage(Client $client): string
    {
        $crawler = $client->request('GET', '/en/user/property');
        $client->waitFor('a.btn-light');
        $editHref = (string) $crawler->filter('a.btn-light')->first()->attr('href');
        preg_match('#/user/property/(\d+)/edit#', $editHref, $matches);
        $this->assertArrayHasKey(1, $matches);

        $photoPage = '/en/user/photo/'.$matches[1].'/edit';
        $client->request('GET', $photoPage);
        $this->waitForPhotoManagerReady($client);

        return $photoPage;
    }

    private function waitForPhotoManagerReady(Client $client): void
    {
        // Dropzone creates the hidden file input after photo.js runs on document ready.
        $client->waitFor('.dz-hidden-input');
        $client->waitFor('.btn-reorder');
        $client->waitForEnabled('.btn-reorder');
        $this->waitForJQuery($client);
    }

    private function enterPhotoReorderMode(Client $client): void
    {
        $this->waitForPhotoManagerReady($client);
        $client->executeScript('document.querySelector(".btn-reorder").click();');
        $client->waitForVisibility('.reorder-help');
    }

    private function savePhotoOrder(Client $client): void
    {
        $this->preparePageReloadCheck($client);
        $client->executeScript('document.querySelector(".btn-reorder").click();');
        // Saving posts the new order over AJAX and then reloads the page.
        $this->waitForPageReload($client);
        $this->waitForPhotoManagerReady($client);
    }

    /**
     * @return list<string>
     */
    private function photoIds(Client $client): array
    {
        try {
            /** @var list<string> $ids */
            $ids = $client->executeScript(
                'return Array.from(document.querySelectorAll(".reorder-ul li")).map((item) => item.id);'
            );
        } catch (WebDriverException) {
            return [];
        }

        return $ids;
    }
}
