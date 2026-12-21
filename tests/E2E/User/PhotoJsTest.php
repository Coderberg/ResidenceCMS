<?php

declare(strict_types=1);

namespace App\Tests\E2E\User;

use App\Tests\Helper\PantherTestHelper;
use Facebook\WebDriver\Exception\NoSuchElementException;
use Facebook\WebDriver\Exception\TimeoutException;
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
        $this->uploadToDropzone($client, $this->fixtureFile('images/bg.jpg'));
        $client->wait()->until(fn (): bool => \count($this->photoIds($client)) > \count($initialIds));

        $uploadedIds = $this->photoIds($client);
        $newIds = array_values(array_diff($uploadedIds, $initialIds));
        $this->assertCount(1, $newIds);

        $client->waitFor('.dz-hidden-input');
        $client->executeScript(\sprintf(
            'window.jQuery("#%s [data-type=delete]").trigger("click");',
            $newIds[0]
        ));
        $this->cancelBootbox($client);
        $this->assertSame($uploadedIds, $this->photoIds($client));

        $client->executeScript(\sprintf(
            'window.jQuery("#%s [data-type=delete]").trigger("click");',
            $newIds[0]
        ));
        $this->confirmBootbox($client);
        $client->wait()->until(fn (): bool => $this->photoIds($client) === $initialIds);
        $this->assertSame($initialIds, $this->photoIds($client));

        $client->waitFor('.dz-hidden-input');
        $firstPhotoId = $initialIds[0];
        $client->waitFor('.btn-reorder');
        $client->executeScript('document.querySelector(".btn-reorder").click();');
        $client->waitForVisibility('.reorder-help');
        $this->assertStringContainsString(
            'Save reordering',
            (string) $client->executeScript('return document.querySelector(".btn-reorder").textContent;')
        );

        $client->executeScript(
            'const list = document.querySelector(".reorder-ul");
            list.appendChild(list.firstElementChild);'
        );
        $client->executeScript('document.querySelector(".btn-reorder").click();');
        $client->wait()->until(static function () use ($client, $firstPhotoId): bool {
            $currentFirst = $client->executeScript('return document.querySelector(".reorder-ul li")?.id;');

            return \is_string($currentFirst) && $currentFirst !== $firstPhotoId;
        });

        $client->waitFor('.dz-hidden-input');
        $client->waitFor('.btn-reorder');
        $client->executeScript('document.querySelector(".btn-reorder").click();');
        $client->waitForVisibility('.reorder-help');
        $client->executeScript(
            'const list = document.querySelector(".reorder-ul");
            list.insertBefore(list.lastElementChild, list.firstElementChild);'
        );
        $client->executeScript('document.querySelector(".btn-reorder").click();');
        $client->wait()->until(fn (): bool => $this->photoIds($client) === $initialIds);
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
        $client->waitFor('.js-photo-dropzone, .dz-hidden-input');

        return $photoPage;
    }

    /**
     * @return list<string>
     */
    private function photoIds(Client $client): array
    {
        /** @var list<string> $ids */
        $ids = $client->executeScript(
            'return Array.from(document.querySelectorAll(".reorder-ul li")).map((item) => item.id);'
        );

        return $ids;
    }
}
