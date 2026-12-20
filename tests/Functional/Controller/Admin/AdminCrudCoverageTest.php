<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller\Admin;

use App\Entity\Category;
use App\Entity\City;
use App\Entity\Currency;
use App\Entity\DealType;
use App\Entity\District;
use App\Entity\Feature;
use App\Entity\Menu;
use App\Entity\Metro;
use App\Entity\Neighborhood;
use App\Entity\Page;
use App\Entity\Photo;
use App\Entity\Property;
use App\Tests\Helper\WebTestHelper;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class AdminCrudCoverageTest extends WebTestCase
{
    use WebTestHelper;

    public function testSaveAndCreateNewRedirectsBackToCreateForm(): void
    {
        $client = $this->authAsAdmin($this);
        $cityId = $this->getRepository($client, City::class)->findOneBy(['slug' => 'miami'])->getId();

        $this->submitSaveAndCreateNew($client, '/en/admin/category/new', [
            'category[name]' => 'Coverage Category',
            'category[slug]' => 'coverage-category',
        ], '/en/admin/category/new');
        $this->deleteBySlug($client, Category::class, 'coverage-category', '/en/admin/category');

        $this->submitSaveAndCreateNew($client, '/en/admin/locations/city/new', [
            'city[name]' => 'Coverage City',
            'city[slug]' => 'coverage-city',
            'city[title]' => 'Coverage City',
        ], '/en/admin/locations/city/new');
        $this->deleteBySlug($client, City::class, 'coverage-city', '/en/admin/locations/city');

        $this->submitSaveAndCreateNew($client, '/en/admin/currency/new', [
            'currency[currency_title]' => 'Coverage',
            'currency[code]' => 'CVG',
        ], '/en/admin/currency/new');
        $currency = $this->getRepository($client, Currency::class)->findOneBy(['code' => 'CVG']);
        $this->assertNotNull($currency);
        $this->deleteById($client, '/en/admin/currency', $currency->getId());

        $this->submitSaveAndCreateNew($client, '/en/admin/deal_type/new', [
            'deal_type[name]' => 'Coverage Deal',
            'deal_type[slug]' => 'coverage-deal',
        ], '/en/admin/deal_type/new');
        $this->deleteBySlug($client, DealType::class, 'coverage-deal', '/en/admin/deal_type');

        $this->submitSaveAndCreateNew($client, '/en/admin/feature/new', [
            'feature[name]' => 'Coverage Feature',
        ], '/en/admin/feature/new');
        $feature = $this->getRepository($client, Feature::class)->findOneBy(['name' => 'Coverage Feature']);
        $this->assertNotNull($feature);
        $this->deleteById($client, '/en/admin/feature', $feature->getId());

        $this->submitSaveAndCreateNew($client, '/en/admin/menu/new', [
            'menu[title]' => 'Coverage Menu',
            'menu[url]' => '/coverage-menu',
            'menu[locale]' => 'en',
        ], '/en/admin/menu/new');
        $menu = $this->getRepository($client, Menu::class)->findOneBy(['url' => '/coverage-menu']);
        $this->assertNotNull($menu);
        $this->deleteById($client, '/en/admin/menu', $menu->getId());

        $this->submitSaveAndCreateNew($client, '/en/admin/locations/district/new', [
            'district[city]' => $cityId,
            'district[name]' => 'Coverage District',
            'district[slug]' => 'coverage-district',
        ], '/en/admin/locations/district/new');
        $this->deleteBySelector($client, District::class, 'coverage-district', '/en/admin/locations/district', '#delete-district-');

        $this->submitSaveAndCreateNew($client, '/en/admin/locations/neighborhood/new', [
            'neighborhood[city]' => $cityId,
            'neighborhood[name]' => 'Coverage Neighborhood',
            'neighborhood[slug]' => 'coverage-neighborhood',
        ], '/en/admin/locations/neighborhood/new');
        $this->deleteBySelector($client, Neighborhood::class, 'coverage-neighborhood', '/en/admin/locations/neighborhood', '#delete-neighborhood-');

        $this->submitSaveAndCreateNew($client, '/en/admin/locations/metro/new', [
            'metro[city]' => $cityId,
            'metro[name]' => 'Coverage Metro',
            'metro[slug]' => 'coverage-metro',
        ], '/en/admin/locations/metro/new');
        $this->deleteBySelector($client, Metro::class, 'coverage-metro', '/en/admin/locations/metro', '#delete-metro-');

        $this->submitSaveAndCreateNew($client, '/en/admin/user/new', [
            'user[profile][full_name]' => 'Coverage User',
            'user[username]' => 'coverage-user',
            'user[profile][phone]' => '000',
            'user[email]' => 'coverage-user@example.com',
            'user[password]' => 'coverage-user',
        ], '/en/admin/user/new');
        $user = $this->getUser($client, 'coverage-user');
        $this->assertNotNull($user);
        $this->deleteById($client, '/en/admin/user', $user->getId());
    }

    public function testInvalidCsrfTokenDoesNotDeleteEntities(): void
    {
        $client = $this->authAsAdmin($this);

        $category = $this->getRepository($client, Category::class)->findOneBy(['slug' => 'villa']);
        $city = $this->getRepository($client, City::class)->findOneBy(['slug' => 'miami']);
        $currency = $this->getRepository($client, Currency::class)->findOneBy(['code' => 'USD']);
        $dealType = $this->getRepository($client, DealType::class)->findOneBy(['slug' => 'sale']);
        $district = $this->getRepository($client, District::class)->findOneBy(['slug' => 'south-tampa']);
        $feature = $this->getRepository($client, Feature::class)->findOneBy(['name' => 'Balcony']);
        $menu = $this->getRepository($client, Menu::class)->findOneBy(['title' => 'Homepage', 'locale' => 'en']);
        $metro = $this->getRepository($client, Metro::class)->findOneBy(['slug' => 'brickell']);
        $neighborhood = $this->getRepository($client, Neighborhood::class)->findOneBy(['slug' => 'downtown']);
        $page = $this->getRepository($client, Page::class)->findOneBy(['slug' => 'about-us', 'locale' => 'en']);
        $property = $this->getRepository($client, Property::class)->findOneBy(['slug' => 'beautiful-villa-for-sale-in-tampa']);
        $user = $this->getUser($client, 'user');
        $photo = $this->getRepository($client, Photo::class)->findOneBy(['photo' => 'demo/8.jpeg']);

        $this->assertNotNull($category);
        $this->assertNotNull($city);
        $this->assertNotNull($currency);
        $this->assertNotNull($dealType);
        $this->assertNotNull($district);
        $this->assertNotNull($feature);
        $this->assertNotNull($menu);
        $this->assertNotNull($metro);
        $this->assertNotNull($neighborhood);
        $this->assertNotNull($page);
        $this->assertNotNull($property);
        $this->assertNotNull($user);
        $this->assertNotNull($photo);

        $this->assertDeleteRejected($client, '/en/category/'.$category->getId().'/delete', '/en/admin/category');
        $this->assertDeleteRejected($client, '/en/city/'.$city->getId().'/delete', '/en/admin/locations/city');
        $this->assertDeleteRejected($client, '/en/currency/'.$currency->getId().'/delete', '/en/admin/currency');
        $this->assertDeleteRejected($client, '/en/deal_type/'.$dealType->getId().'/delete', '/en/admin/deal_type');
        $this->assertDeleteRejected($client, '/en/district/'.$district->getId().'/delete', '/en/admin/locations/district');
        $this->assertDeleteRejected($client, '/en/feature/'.$feature->getId().'/delete', '/en/admin/feature');
        $this->assertDeleteRejected($client, '/en/admin/menu/'.$menu->getId().'/delete', '/en/admin/menu');
        $this->assertDeleteRejected($client, '/en/metro/'.$metro->getId().'/delete', '/en/admin/locations/metro');
        $this->assertDeleteRejected($client, '/en/neighborhood/'.$neighborhood->getId().'/delete', '/en/admin/locations/neighborhood');
        $this->assertDeleteRejected($client, '/en/page/'.$page->getId().'/delete', '/en/admin/page');
        $this->assertDeleteRejected($client, '/en/property/'.$property->getId().'/delete', '/en/admin/property');
        $this->assertDeleteRejected($client, '/en/user/'.$user->getId().'/delete', '/en/admin/user');
        $this->assertDeleteRejected(
            $client,
            \sprintf('/en/property/%d/photo/%d/delete', $property->getId(), $photo->getId()),
            '/en/admin/photo/'.$property->getId().'/edit'
        );

        $this->assertNotNull($this->getRepository($client, Category::class)->find($category->getId()));
        $this->assertNotNull($this->getRepository($client, Photo::class)->find($photo->getId()));
        $this->assertNotNull($this->getUser($client, 'user'));
    }

    /**
     * @param array<string, mixed> $values
     */
    private function submitSaveAndCreateNew(
        \Symfony\Bundle\FrameworkBundle\KernelBrowser $client,
        string $url,
        array $values,
        string $expectedRedirect,
    ): void {
        $crawler = $client->request(Request::METHOD_GET, $url);
        $form = $crawler->selectButton('Save and create new')->form($values);
        $client->submit($form);

        $this->assertSame(Response::HTTP_FOUND, $client->getResponse()->getStatusCode(), (string) $client->getResponse()->getContent());
        $this->assertResponseRedirects($expectedRedirect);
    }

    private function deleteBySlug(
        \Symfony\Bundle\FrameworkBundle\KernelBrowser $client,
        string $entity,
        string $slug,
        string $indexUrl,
    ): void {
        $record = $this->getRepository($client, $entity)->findOneBy(['slug' => $slug]);
        $this->assertNotNull($record);
        $this->deleteById($client, $indexUrl, $record->getId());
        $this->assertNull($this->getRepository($client, $entity)->findOneBy(['slug' => $slug]));
    }

    private function deleteBySelector(
        \Symfony\Bundle\FrameworkBundle\KernelBrowser $client,
        string $entity,
        string $slug,
        string $indexUrl,
        string $selectorPrefix,
    ): void {
        $record = $this->getRepository($client, $entity)->findOneBy(['slug' => $slug]);
        $this->assertNotNull($record);
        $crawler = $client->request(Request::METHOD_GET, $indexUrl);
        $client->submit($crawler->filter($selectorPrefix.$record->getId())->form());
        $this->assertSame(Response::HTTP_FOUND, $client->getResponse()->getStatusCode(), (string) $client->getResponse()->getContent());
        $this->assertNull($this->getRepository($client, $entity)->findOneBy(['slug' => $slug]));
    }

    private function deleteById(
        \Symfony\Bundle\FrameworkBundle\KernelBrowser $client,
        string $indexUrl,
        int $id,
    ): void {
        $crawler = $client->request(Request::METHOD_GET, $indexUrl);
        $client->submit($crawler->filter('#delete-form-'.$id)->form());
        $this->assertSame(Response::HTTP_FOUND, $client->getResponse()->getStatusCode(), (string) $client->getResponse()->getContent());
    }

    private function assertDeleteRejected(
        \Symfony\Bundle\FrameworkBundle\KernelBrowser $client,
        string $url,
        string $expectedRedirect,
    ): void {
        $client->request(Request::METHOD_POST, $url, ['token' => 'invalid']);
        $this->assertResponseRedirects($expectedRedirect);
    }
}
