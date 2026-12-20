<?php

declare(strict_types=1);

namespace App\Tests\Integration\Coverage;

use App\Controller\Auth\LoginController;
use App\Entity\City;
use App\Entity\DealType;
use App\Entity\District;
use App\Entity\Neighborhood;
use App\Entity\Profile;
use App\Entity\Property;
use App\Entity\PropertyDescription;
use App\Entity\User;
use App\Repository\ProfileRepository;
use App\Repository\SimilarRepository;
use App\Repository\UserPropertyRepository;
use App\Service\User\PropertyService;
use App\Transformer\PropertyTransformer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

final class KernelCoverageTest extends KernelTestCase
{
    public function testProfileRepositoryIsAvailable(): void
    {
        self::bootKernel();
        $repository = self::getContainer()->get('doctrine')->getRepository(Profile::class);

        $this->assertInstanceOf(ProfileRepository::class, $repository);
        $this->assertNotEmpty($repository->findAll());
    }

    public function testLoginLogoutActionIsUnreachableInProductionFlow(): void
    {
        self::bootKernel();
        $controller = self::getContainer()->get(LoginController::class);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('This should never be reached!');
        $controller->logout();
    }

    public function testPropertyServiceContentHelpers(): void
    {
        self::bootKernel();
        $this->bootSession();
        $service = self::getContainer()->get(PropertyService::class);
        $transformer = self::getContainer()->get(PropertyTransformer::class);

        $plain = $this->propertyWithContent("Hello\nWorld");
        $service->contentToHtml($plain, false);
        $this->assertSame('Hello<br>World', $plain->getPropertyDescription()->getContent());

        $html = $this->propertyWithContent('<p>Keep</p><script>alert(1)</script>');
        $service->contentToHtml($html, true);
        $this->assertSame('<p>Keep</p><script>alert(1)</script>', $html->getPropertyDescription()->getContent());

        $sanitized = $this->propertyWithContent('<p>Keep</p><script>alert(1)</script>');
        $transformer->removeScriptsFromHtml($sanitized);
        $this->assertStringNotContainsString('<script>', (string) $sanitized->getPropertyDescription()->getContent());
        $this->assertStringContainsString('Keep', (string) $sanitized->getPropertyDescription()->getContent());
    }

    public function testSimilarRepositoryBranches(): void
    {
        self::bootKernel();
        $container = self::getContainer();
        $entityManager = $container->get('doctrine')->getManager();
        $settings = $entityManager->getRepository(\App\Entity\Settings::class);
        $similar = $container->get(SimilarRepository::class);
        $propertyRepository = $entityManager->getRepository(Property::class);

        $settings->updateSetting('show_similar_properties', '0');
        $entityManager->clear();
        $villa = $propertyRepository->findOneBy(['slug' => 'beautiful-villa-for-sale-in-tampa']);
        $this->assertInstanceOf(Property::class, $villa);
        $this->assertSame([], $similar->findSimilarProperties($villa));

        $settings->updateSetting('show_similar_properties', '1');
        $entityManager->clear();
        $villa = $propertyRepository->findOneBy(['slug' => 'beautiful-villa-for-sale-in-tampa']);
        $this->assertInstanceOf(Property::class, $villa);

        $studio = $propertyRepository->findOneBy(['slug' => 'bright-and-cheerful-alcove-studio']);
        $this->assertInstanceOf(Property::class, $studio);
        $this->assertNotSame([], $similar->findSimilarProperties($studio));

        $this->assertSame([], $similar->findSimilarProperties($villa));

        $penthouse = $propertyRepository->findOneBy(['slug' => 'stylish-two-level-penthouse-in-palm-beach']);
        $this->assertInstanceOf(Property::class, $penthouse);
        $this->assertSame([], $similar->findSimilarProperties($penthouse));

        $districtOnly = $this->createPublishedProperty($entityManager, $villa);
        $districtOnly->setNeighborhood(null);
        $districtOnly->setDistrict($villa->getDistrict());
        $entityManager->flush();
        $this->assertIsArray($similar->findSimilarProperties($districtOnly));

        $entityManager->remove($districtOnly);
        $entityManager->flush();
        $settings->updateSetting('show_similar_properties', '0');
        $entityManager->clear();
    }

    private function bootSession(): void
    {
        $request = Request::create('/');
        $request->setSession(new Session(new MockArraySessionStorage()));
        self::getContainer()->get(RequestStack::class)->push($request);
    }

    public function testUserPropertyRepositoryChangeStateFailure(): void
    {
        self::bootKernel();
        $container = self::getContainer();
        $entityManager = $container->get('doctrine')->getManager();
        $repository = $container->get(UserPropertyRepository::class);
        $property = $entityManager->getRepository(Property::class)->findOneBy(['slug' => 'beautiful-villa-for-sale-in-tampa']);
        $this->assertInstanceOf(Property::class, $property);

        $entityManager->close();

        $this->assertFalse($repository->changeState($property, 'private'));
    }

    private function propertyWithContent(string $content): Property
    {
        $property = new Property();
        $property->setPropertyDescription((new PropertyDescription())->setContent($content));

        return $property;
    }

    private function createPublishedProperty(object $entityManager, Property $source): Property
    {
        $author = $entityManager->getRepository(User::class)->findOneBy(['username' => 'admin']);
        $city = $entityManager->getRepository(City::class)->findOneBy(['slug' => 'tampa']);
        $dealType = $entityManager->getRepository(DealType::class)->findOneBy(['slug' => 'sale']);
        $category = $source->getCategory();

        $property = new Property();
        $property->setAuthor($author);
        $property->setCity($city);
        $property->setDealType($dealType);
        $property->setCategory($category);
        $property->setDistrict($entityManager->getRepository(District::class)->findOneBy(['slug' => 'south-tampa']));
        $property->setNeighborhood($entityManager->getRepository(Neighborhood::class)->findOneBy(['slug' => 'culbreath-isles']));
        $property->setSlug('coverage-similar-district');
        $property->setAddress('coverage');
        $property->setPriorityNumber(0);
        $property->setState('published');
        $property->setPropertyDescription((new PropertyDescription())->setTitle('coverage')->setContent('coverage'));

        $entityManager->persist($property->getPropertyDescription());
        $entityManager->persist($property);
        $entityManager->flush();

        return $property;
    }
}
