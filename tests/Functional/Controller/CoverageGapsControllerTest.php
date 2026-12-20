<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Entity\Feature;
use App\Entity\Photo;
use App\Entity\Property;
use App\Entity\Settings;
use App\Entity\User;
use App\Tests\Helper\WebTestHelper;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class CoverageGapsControllerTest extends WebTestCase
{
    use WebTestHelper;

    public function testLoggedInAdminIsRedirectedAwayFromLogin(): void
    {
        $client = $this->authAsAdmin($this);
        $client->request(Request::METHOD_GET, '/en/login');
        $this->assertResponseRedirects('/en/admin');
    }

    public function testLoggedInUserIsRedirectedAwayFromLogin(): void
    {
        $client = $this->authAsUser($this);
        $client->request(Request::METHOD_GET, '/en/login');
        $this->assertResponseRedirects('/en/user/property');
    }

    public function testLoggedInUserCannotOpenRegisterPage(): void
    {
        $client = $this->authAsUser($this);
        $client->request(Request::METHOD_GET, '/en/register');

        $this->assertResponseRedirects('/en/user/property');
    }

    public function testPageFallsBackToSlugWhenLocaleDoesNotMatch(): void
    {
        $client = self::createClient();
        $client->request(Request::METHOD_GET, '/ru/info/about-us');

        $this->assertResponseIsSuccessful();
    }

    public function testSearchFiltersByManyBedroomsAndFeature(): void
    {
        $client = self::createClient();
        $feature = $this->getRepository($client, Feature::class)->findOneBy(['name' => 'Secure parking']);
        $this->assertNotNull($feature);

        $crawler = $client->request(Request::METHOD_GET, '/en/?bedrooms=4');
        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $crawler->filter('.property-box-img')->count());

        $crawler = $client->request(Request::METHOD_GET, '/en/?feature='.$feature->getId());
        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $crawler->filter('.property-box-img')->count());
    }

    public function testMapSkipsMissingAndInvalidCoordinates(): void
    {
        $client = self::createClient();
        $entityManager = $client->getContainer()->get('doctrine')->getManager();
        $property = $this->getRepository($client, Property::class)->findOneBy(['slug' => 'beautiful-villa-for-sale-in-tampa']);
        $this->assertInstanceOf(Property::class, $property);

        $originalLatitude = $property->getLatitude();
        $originalLongitude = $property->getLongitude();
        $originalCenter = $this->getRepository($client, Settings::class)
            ->findOneBy(['setting_name' => 'map_center'])
            ->getSettingValue();

        try {
            $property->setLatitude(null);
            $property->setLongitude(null);
            $entityManager->flush();
            $client->request(Request::METHOD_GET, '/en/map');
            $this->assertResponseIsSuccessful();

            $property = $this->getRepository($client, Property::class)->findOneBy(['slug' => 'beautiful-villa-for-sale-in-tampa']);
            $this->assertInstanceOf(Property::class, $property);
            $property->setLatitude('invalid');
            $property->setLongitude('also-invalid');
            $client->getContainer()->get('doctrine')->getManager()->flush();
            $client->request(Request::METHOD_GET, '/en/map');
            $this->assertResponseIsSuccessful();

            $this->updateSettings($client, ['map_center' => '']);
            $client->request(Request::METHOD_GET, '/en/map');
            $this->assertResponseIsSuccessful();

            $this->updateSettings($client, ['map_center' => 'not-a-center']);
            $client->request(Request::METHOD_GET, '/en/map');
            $this->assertResponseIsSuccessful();

            $this->updateSettings($client, ['map_center' => 'bad,coords']);
            $client->request(Request::METHOD_GET, '/en/map');
            $this->assertResponseIsSuccessful();
        } finally {
            $this->restorePropertyCoordinates('beautiful-villa-for-sale-in-tampa', $originalLatitude, $originalLongitude);
            $this->restoreMapCenter($originalCenter);
        }
    }

    public function testSimilarPropertiesCoverDistrictFallback(): void
    {
        $client = self::createClient();
        $this->updateSettings($client, ['show_similar_properties' => '1']);

        $villa = $this->getRepository($client, Property::class)->findOneBy(['slug' => 'beautiful-villa-for-sale-in-tampa']);
        $penthouse = $this->getRepository($client, Property::class)->findOneBy(['slug' => 'stylish-two-level-penthouse-in-palm-beach']);
        $this->assertInstanceOf(Property::class, $villa);
        $this->assertInstanceOf(Property::class, $penthouse);

        $client->request(Request::METHOD_GET, \sprintf(
            '/en/%s/%s/%d',
            $villa->getCity()->getSlug(),
            $villa->getSlug(),
            $villa->getId()
        ));
        $this->assertResponseIsSuccessful();

        $client->request(Request::METHOD_GET, \sprintf(
            '/en/%s/%s/%d',
            $penthouse->getCity()->getSlug(),
            $penthouse->getSlug(),
            $penthouse->getId()
        ));
        $this->assertResponseIsSuccessful();

        $this->resetSettings($client);
    }

    public function testUserPropertyUpdateRejectsInvalidState(): void
    {
        $client = $this->authAsUser($this);
        $property = $this->getRepository($client, Property::class)->findOneBy(['slug' => 'interesting-two-bedroom-apartment-for-sale']);
        $this->assertInstanceOf(Property::class, $property);

        $crawler = $client->request(Request::METHOD_GET, '/en/user/property');
        $token = $this->getCsrfToken($crawler);

        $client->request(
            Request::METHOD_GET,
            \sprintf('/en/user/property/%d/update?state=archived&csrf_token=%s', $property->getId(), $token)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        $this->assertJsonStringEqualsJsonString('{"status":"fail"}', (string) $client->getResponse()->getContent());
    }

    public function testPhotoDeleteRejectsInvalidCsrfToken(): void
    {
        $client = $this->authAsUser($this);
        $property = $this->getRepository($client, Property::class)
            ->findOneBy(['slug' => 'furnished-renovated-2-bedroom-2-bathroom-flat']);
        $photo = $this->getRepository($client, Photo::class)->findOneBy([
            'property' => $property,
        ]);
        $this->assertInstanceOf(Property::class, $property);
        $this->assertInstanceOf(Photo::class, $photo);

        $client->request(Request::METHOD_POST, '/en/user/photo/'.$photo->getId().'/delete', [
            'token' => 'invalid',
        ]);

        $this->assertResponseRedirects('/en/user/photo/'.$property->getId().'/edit');
        $this->assertNotNull($this->getRepository($client, Photo::class)->find($photo->getId()));
    }

    public function testInvalidUploadsAreRejected(): void
    {
        $adminClient = $this->authAsAdmin($this);
        $property = $this->getRepository($adminClient, Property::class)
            ->findOneBy(['slug' => 'interesting-two-bedroom-apartment-for-sale']);
        $this->assertInstanceOf(Property::class, $property);

        $crawler = $adminClient->request(Request::METHOD_GET, '/en/admin/photo/'.$property->getId().'/edit');
        $token = $this->getCsrfToken($crawler);
        $invalidFile = $this->createInvalidUpload();

        $adminClient->request(
            Request::METHOD_POST,
            '/en/admin/photo/'.$property->getId().'/upload',
            ['csrf_token' => $token],
            ['file' => $invalidFile]
        );
        $this->assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);

        $crawler = $adminClient->request(Request::METHOD_GET, '/en/admin/settings/header');
        $token = $this->getCsrfToken($crawler);
        $adminClient->request(
            Request::METHOD_POST,
            '/en/admin/setting/upload_header_image',
            ['csrf_token' => $token],
            ['file' => $this->createInvalidUpload()]
        );
        $this->assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    public function testHeaderSettingsFormCanBeSaved(): void
    {
        $client = $this->authAsAdmin($this);
        $crawler = $client->request(Request::METHOD_GET, '/en/admin/settings/header');
        $form = $crawler->selectButton('Save changes')->form([
            'filter_settings[show_filter_by_guests]' => '1',
        ]);
        $client->submit($form);

        $this->assertResponseRedirects('/en/admin/settings/header');
        $this->resetSettings($client);
    }

    public function testPasswordResetRejectsUnknownAndExpiredTokens(): void
    {
        $client = self::createClient();
        $client->request(Request::METHOD_GET, '/en/password/reset/missing-token');
        $this->assertResponseRedirects('/en/login');

        $entityManager = $client->getContainer()->get('doctrine')->getManager();
        $user = $this->getUser($client, 'user');
        $this->assertInstanceOf(User::class, $user);
        $user->setConfirmationToken('expired-token');
        $user->setPasswordRequestedAt(new \DateTime('-2 days'));
        $entityManager->flush();

        try {
            $client->request(Request::METHOD_GET, '/en/password/reset/expired-token');
            $this->assertResponseRedirects('/en/password/reset');
        } finally {
            $this->clearUserPasswordResetState();
        }
    }

    public function testVerifiedUserDoesNotNeedResendLink(): void
    {
        $client = $this->authAsUser($this);
        $user = $this->getUser($client, 'user');
        $this->assertInstanceOf(User::class, $user);
        $this->assertTrue($user->isVerified());

        $crawler = $client->request(Request::METHOD_GET, '/en/user/property');
        $token = $this->getCsrfToken($crawler);
        $client->request(Request::METHOD_GET, '/en/auth/should_link_be_visible', [
            'csrf_token' => $token,
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertJsonStringEqualsJsonString('{"display":false}', (string) $client->getResponse()->getContent());
    }

    public function testGoogleAuthenticatorRejectsSecretWhenAlreadyEnabled(): void
    {
        $client = $this->authAsUser($this);
        $entityManager = $client->getContainer()->get('doctrine')->getManager();
        $user = $this->getUser($client, 'user');
        $this->assertInstanceOf(User::class, $user);
        $user->setGoogleAuthenticatorSecret('ALREADYENABLEDSECRET');
        $entityManager->flush();

        try {
            $crawler = $client->request(Request::METHOD_GET, '/en/user/security');
            $token = $crawler->filter('[name="auth_token"]')->attr('value');
            $client->request(Request::METHOD_GET, '/en/user/google_authenticator_code', [
                'csrf_token' => $token,
            ]);

            $this->assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        } finally {
            $this->clearGoogleAuthenticatorSecret();
        }
    }

    public function testGoogleAuthenticatorDisableFailureIsHandled(): void
    {
        $client = $this->authAsUser($this);
        $client->disableReboot();
        $crawler = $client->request(Request::METHOD_GET, '/en/user/security');
        $token = $crawler->filter('[name="auth_token"]')->attr('value');

        $client->getContainer()->get('doctrine')->getManager()->getEventManager()->addEventListener(
            ['onFlush'],
            new class {
                public function onFlush(): never
                {
                    throw new \RuntimeException('forced flush failure');
                }
            }
        );

        try {
            $client->request(Request::METHOD_DELETE, '/en/user/google_authenticator_code', [
                'csrf_token' => $token,
            ]);

            $this->assertResponseIsSuccessful();
        } finally {
            $this->clearGoogleAuthenticatorSecret();
        }
    }

    public function testUserPropertyUpdateReturnsErrorWhenStateCannotBeSaved(): void
    {
        $client = $this->authAsUser($this);
        $client->disableReboot();
        $property = $this->getRepository($client, Property::class)
            ->findOneBy(['slug' => 'interesting-two-bedroom-apartment-for-sale']);
        $this->assertInstanceOf(Property::class, $property);
        $entityManager = $client->getContainer()->get('doctrine')->getManager();
        $property->setState('published');
        $entityManager->flush();

        $crawler = $client->request(Request::METHOD_GET, '/en/user/property');
        $token = $this->getCsrfToken($crawler);

        $client->getContainer()->get('doctrine')->getManager()->getEventManager()->addEventListener(
            ['onFlush'],
            new class {
                public function onFlush(): never
                {
                    throw new \RuntimeException('forced flush failure');
                }
            }
        );

        $client->request(
            Request::METHOD_GET,
            \sprintf('/en/user/property/%d/update?state=private&csrf_token=%s', $property->getId(), $token)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_INTERNAL_SERVER_ERROR);

        self::ensureKernelShutdown();
        $client = $this->authAsUser($this);
        $restored = $this->getRepository($client, Property::class)
            ->findOneBy(['slug' => 'interesting-two-bedroom-apartment-for-sale']);
        $this->assertInstanceOf(Property::class, $restored);
        $restored->setState('published');
        $client->getContainer()->get('doctrine')->getManager()->flush();
    }

    public function testUserCanEditPropertyWhenHtmlIsAllowed(): void
    {
        $client = $this->authAsUser($this);
        $this->updateSettings($client, ['allow_html' => '1']);
        $property = $this->getRepository($client, Property::class)
            ->findOneBy(['slug' => 'interesting-two-bedroom-apartment-for-sale']);
        $this->assertInstanceOf(Property::class, $property);

        try {
            $crawler = $client->request(Request::METHOD_GET, '/en/user/property/'.$property->getId().'/edit');
            $this->assertResponseIsSuccessful();
            $form = $crawler->selectButton('Save changes')->form();
            $client->submit($form);

            $this->assertResponseRedirects('/en/user/photo/'.$property->getId().'/edit');
        } finally {
            $this->resetSettings($client);
        }
    }

    private function clearGoogleAuthenticatorSecret(): void
    {
        self::ensureKernelShutdown();
        $client = self::createClient();
        $user = $this->getUser($client, 'user');
        $this->assertInstanceOf(User::class, $user);
        $user->setGoogleAuthenticatorSecret(null);
        $client->getContainer()->get('doctrine')->getManager()->flush();
    }

    private function clearUserPasswordResetState(): void
    {
        self::ensureKernelShutdown();
        $client = self::createClient();
        $user = $this->getUser($client, 'user');
        $this->assertInstanceOf(User::class, $user);
        $user->setConfirmationToken(null);
        $user->setPasswordRequestedAt(null);
        $client->getContainer()->get('doctrine')->getManager()->flush();
    }

    private function restorePropertyCoordinates(string $slug, ?string $latitude, ?string $longitude): void
    {
        self::ensureKernelShutdown();
        $client = self::createClient();
        $property = $this->getRepository($client, Property::class)->findOneBy(['slug' => $slug]);
        $this->assertInstanceOf(Property::class, $property);
        $property->setLatitude($latitude);
        $property->setLongitude($longitude);
        $client->getContainer()->get('doctrine')->getManager()->flush();
    }

    private function restoreMapCenter(?string $center): void
    {
        self::ensureKernelShutdown();
        $client = self::createClient();
        $this->updateSettings($client, ['map_center' => $center]);
    }

    private function createInvalidUpload(): UploadedFile
    {
        $path = sys_get_temp_dir().'/coverage-invalid-upload.txt';
        file_put_contents($path, 'not-an-image');

        return new UploadedFile($path, 'coverage-invalid-upload.txt', 'text/plain', null, true);
    }
}
