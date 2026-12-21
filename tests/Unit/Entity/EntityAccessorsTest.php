<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Dto\FeedbackDto;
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
use App\Entity\Profile;
use App\Entity\Property;
use App\Entity\PropertyDescription;
use App\Entity\Settings;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

final class EntityAccessorsTest extends TestCase
{
    public function testCityRelationHelpers(): void
    {
        $city = new City();
        $property = new Property();
        $neighborhood = new Neighborhood();
        $metro = new Metro();
        $district = new District();

        $this->assertCount(0, $city->getProperties());
        $this->assertCount(0, $city->getNeighborhoods());
        $this->assertCount(0, $city->getMetroStations());
        $this->assertCount(0, $city->getDistricts());

        $city->addProperty($property);
        $city->addProperty($property);
        $this->assertTrue($city->getProperties()->contains($property));
        $this->assertSame($city, $property->getCity());

        $city->removeProperty($property);
        $this->assertFalse($city->getProperties()->contains($property));
        $this->assertNull($property->getCity());

        $city->addProperty($property);
        $property->setCity(null);
        $city->removeProperty($property);
        $this->assertNull($property->getCity());

        $city->addNeighborhood($neighborhood);
        $city->addNeighborhood($neighborhood);
        $this->assertSame($city, $neighborhood->getCity());
        $city->removeNeighborhood($neighborhood);
        $this->assertNull($neighborhood->getCity());

        $city->addMetroStation($metro);
        $city->addMetroStation($metro);
        $this->assertSame($city, $metro->getCity());
        $city->removeMetroStation($metro);
        $this->assertNull($metro->getCity());

        $city->addDistrict($district);
        $city->addDistrict($district);
        $this->assertSame($city, $district->getCity());
        $city->removeDistrict($district);
        $this->assertNull($district->getCity());

        $city->setTitle('Miami title');
        $this->assertSame('Miami title', $city->getTitle());
    }

    public function testPropertyTraitAndOwningSides(): void
    {
        $property = new Property();
        $category = new Category();
        $dealType = new DealType();
        $district = new District();
        $neighborhood = new Neighborhood();
        $metro = new Metro();

        $this->assertCount(0, $this->readProtectedProperties($category));

        $this->callProtected($category, 'addProperty', [$property]);
        $this->callProtected($category, 'addProperty', [$property]);
        $this->assertTrue($this->readProtectedProperties($category)->contains($property));
        $this->assertSame($category, $property->getCategory());

        $this->callProtected($category, 'removeProperty', [$property]);
        $this->assertFalse($this->readProtectedProperties($category)->contains($property));
        $this->assertNull($property->getCategory());

        $this->callProtected($dealType, 'addProperty', [$property]);
        $this->assertSame($dealType, $property->getDealType());
        $property->setDealType(null);
        $this->callProtected($dealType, 'removeProperty', [$property]);

        $this->callProtected($district, 'addProperty', [$property]);
        $this->assertSame($district, $property->getDistrict());
        $this->callProtected($district, 'removeProperty', [$property]);

        $this->callProtected($neighborhood, 'addProperty', [$property]);
        $this->assertSame($neighborhood, $property->getNeighborhood());
        $this->callProtected($neighborhood, 'removeProperty', [$property]);

        $this->callProtected($metro, 'addProperty', [$property]);
        $this->assertSame($metro, $property->getMetroStation());
        $this->callProtected($metro, 'removeProperty', [$property]);
    }

    public function testPropertyAccessors(): void
    {
        $property = new Property();
        $photo = new Photo();
        $feature = new Feature();
        $description = (new PropertyDescription())->setContent('Hello');
        $createdAt = new \DateTime('2020-01-01');

        $property->setBathroomsNumber(2);
        $property->setBedroomsNumber(3);
        $property->setMaxGuests(4);
        $property->setPrice(1500);
        $property->setPriceType('mo');
        $property->setShowMap(true);
        $property->setAvailableNow(true);
        $property->setDistrict(new District());
        $property->setLatitude('25.7617');
        $property->setLongitude('-80.1918');
        $property->setCreatedAt($createdAt);
        $property->setUpdatedAt($createdAt);

        $this->assertSame(2, $property->getBathroomsNumber());
        $this->assertSame(3, $property->getBedroomsNumber());
        $this->assertSame(4, $property->getMaxGuests());
        $this->assertSame(1500, $property->getPrice());
        $this->assertSame('mo', $property->getPriceType());
        $this->assertTrue($property->getShowMap());
        $this->assertTrue($property->getAvailableNow());
        $this->assertSame('25.7617', $property->getLatitude());
        $this->assertSame('-80.1918', $property->getLongitude());
        $this->assertSame($createdAt, $property->getCreatedAt());
        $this->assertSame($createdAt, $property->getUpdatedAt());

        $property->addPhoto($photo);
        $property->addPhoto($photo);
        $this->assertTrue($property->getPhotos()->contains($photo));
        $this->assertSame($property, $photo->getProperty());
        $property->removePhoto($photo);
        $this->assertNull($photo->getProperty());

        $property->addPhoto($photo);
        $photo->setProperty(null);
        $property->removePhoto($photo);

        $property->addFeature($feature);
        $property->addFeature($feature);
        $this->assertTrue($property->getFeatures()->contains($feature));
        $property->removeFeature($feature);
        $this->assertFalse($property->getFeatures()->contains($feature));

        $property->setPropertyDescription($description);
        $this->assertSame($property, $description->getProperty());
        $this->assertSame($description, $property->getPropertyDescription());

        $photo->setSortOrder(7);
        $this->assertSame(7, $photo->getSortOrder());
    }

    public function testFeatureAccessors(): void
    {
        $feature = new Feature();
        $property = new Property();

        $feature->setName('Pool');
        $feature->setIcon('<i class="fas fa-water"></i>');
        $feature->addProperty($property);
        $feature->addProperty($property);

        $this->assertSame('Pool', $feature->getName());
        $this->assertSame('<i class="fas fa-water"></i>', $feature->getIcon());
        $this->assertTrue($feature->getProperties()->contains($property));
        $this->assertTrue($property->getFeatures()->contains($feature));

        $feature->removeProperty($property);
        $this->assertFalse($feature->getProperties()->contains($property));
        $this->assertFalse($property->getFeatures()->contains($feature));
    }

    public function testUserAccessors(): void
    {
        $user = new User();
        $property = new Property();
        $profile = new Profile();

        $this->assertSame(['ROLE_USER'], $user->getRoles());

        $user->setUsername('tester');
        $user->setEmail('tester@example.com');
        $user->setPassword('secret');
        $user->setRoles(['ROLE_ADMIN']);
        $user->eraseCredentials();
        $user->addProperty($property);
        $user->addProperty($property);

        $this->assertSame('tester', $user->getUserIdentifier());
        $this->assertSame(['ROLE_ADMIN'], $user->getRoles());
        $this->assertTrue($user->getProperties()->contains($property));
        $this->assertSame($user, $property->getAuthor());

        $user->removeProperty($property);
        $this->assertNull($property->getAuthor());

        $user->addProperty($property);
        $property->setAuthor(null);
        $user->removeProperty($property);

        $user->setPasswordRequestedAt(new \DateTime('-2 hours'));
        $this->assertFalse($user->isPasswordRequestNonExpired(3600));
        $user->setPasswordRequestedAt(new \DateTime('now'));
        $this->assertTrue($user->isPasswordRequestNonExpired(3600));

        $user->setProfile($profile);
        $this->assertSame($user, $profile->getUser());
        $this->assertSame($profile, $user->getProfile());

        $payload = $user->__serialize();
        $restored = new User();
        $restored->__unserialize($payload);
        $this->assertSame('tester', $restored->getUsername());
        $this->assertSame('secret', $restored->getPassword());
    }

    public function testRemainingEntityAccessors(): void
    {
        $settings = new Settings();
        $settings->setSettingName('title');
        $settings->setSettingValue('Site');
        $this->assertSame('title', $settings->getSettingName());
        $this->assertSame('Site', $settings->getSettingValue());

        $currency = new Currency();
        $currency->setSymbolLeft('$');
        $currency->setSymbolRight('USD');
        $this->assertSame('$', $currency->getSymbolLeft());
        $this->assertSame('USD', $currency->getSymbolRight());

        $menu = new Menu();
        $menu->setSortOrder(3);
        $this->assertSame(3, $menu->getSortOrder());

        $page = new Page();
        $page->setContactEmailAddress('info@example.com');
        $this->assertSame('info@example.com', $page->getContactEmailAddress());

        $feedback = new FeedbackDto();
        $feedback->setSubject('Hello');
        $this->assertSame('Hello', $feedback->getSubject());
    }

    /**
     * @return \Doctrine\Common\Collections\Collection<int, Property>
     */
    private function readProtectedProperties(object $entity): \Doctrine\Common\Collections\Collection
    {
        return $this->callProtected($entity, 'getProperties');
    }

    private function callProtected(object $entity, string $method, array $arguments = []): mixed
    {
        $reflection = new \ReflectionMethod($entity, $method);

        return $reflection->invokeArgs($entity, $arguments);
    }
}
