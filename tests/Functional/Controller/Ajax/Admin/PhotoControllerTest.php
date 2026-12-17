<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller\Ajax\Admin;

use App\Entity\Property;
use App\Tests\Helper\WebTestHelper;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;

final class PhotoControllerTest extends WebTestCase
{
    use WebTestHelper;

    public function testSortRequiresCsrfToken(): void
    {
        $client = $this->authAsAdmin($this);
        $property = $this->getRepository($client, Property::class)
            ->findOneBy(['slug' => 'interesting-two-bedroom-apartment-for-sale']);

        $client->request(Request::METHOD_POST, '/en/admin/photo/'.$property->getId().'/sort', [
            'ids' => [1, 2],
        ]);

        $this->assertResponseStatusCodeSame(419);
    }

    public function testSortPhotos(): void
    {
        $client = $this->authAsAdmin($this);
        $property = $this->getRepository($client, Property::class)
            ->findOneBy(['slug' => 'interesting-two-bedroom-apartment-for-sale']);

        $crawler = $client->request(Request::METHOD_GET, '/en/admin/photo/'.$property->getId().'/edit');
        $token = $this->getCsrfToken($crawler);

        $itemsArray = $property->getPhotos()->map(static fn ($item) => $item->getId())->getValues();
        $uri = '/en/admin/photo/'.$property->getId().'/sort';

        $client->request(Request::METHOD_POST, $uri, [
            'csrf_token' => $token,
            'ids' => array_reverse($itemsArray),
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertTrue(
            $client->getResponse()->headers->contains('Content-Type', 'application/json'),
            'the "Content-Type" header is "application/json"'
        );
    }

    public function testUploadPhoto(): void
    {
        $client = $this->authAsAdmin($this);
        $property = $this->getRepository($client, Property::class)
            ->findOneBy(['slug' => 'interesting-two-bedroom-apartment-for-sale']);

        $crawler = $client->request(Request::METHOD_GET, '/en/admin/photo/'.$property->getId().'/edit');
        $this->assertResponseIsSuccessful();

        $photo = __DIR__.'/../../../../../public/images/bg.jpg';
        $form = $crawler->filter('.js-photo-dropzone')->form();
        $form['file']->upload($photo);
        $client->submit($form);

        $this->assertResponseIsSuccessful();
    }
}
