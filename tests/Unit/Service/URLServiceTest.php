<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Entity\City;
use App\Entity\Property;
use App\Service\URLService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;

final class URLServiceTest extends TestCase
{
    public function testIsCanonicalReturnsTrueWhenSlugsMatch(): void
    {
        $service = new URLService($this->createMock(RouterInterface::class));
        $property = $this->createProperty('miami', 'beach-house');
        $request = Request::create('/en/miami/beach-house/1');
        $request->attributes->set('citySlug', 'miami');
        $request->attributes->set('slug', 'beach-house');

        $this->assertTrue($service->isCanonical($property, $request));
    }

    public function testIsCanonicalReturnsFalseWhenCitySlugDiffers(): void
    {
        $service = new URLService($this->createMock(RouterInterface::class));
        $property = $this->createProperty('miami', 'beach-house');
        $request = Request::create('/en/tampa/beach-house/1');
        $request->attributes->set('citySlug', 'tampa');
        $request->attributes->set('slug', 'beach-house');

        $this->assertFalse($service->isCanonical($property, $request));
    }

    public function testIsCanonicalReturnsFalseWhenPropertySlugDiffers(): void
    {
        $service = new URLService($this->createMock(RouterInterface::class));
        $property = $this->createProperty('miami', 'beach-house');
        $request = Request::create('/en/miami/other-slug/1');
        $request->attributes->set('citySlug', 'miami');
        $request->attributes->set('slug', 'other-slug');

        $this->assertFalse($service->isCanonical($property, $request));
    }

    public function testGenerateCanonicalUsesRouter(): void
    {
        $router = $this->createMock(RouterInterface::class);
        $router->expects($this->once())
            ->method('generate')
            ->with(
                'property_show',
                [
                    'id' => 42,
                    'citySlug' => 'miami',
                    'slug' => 'beach-house',
                ],
                UrlGeneratorInterface::ABSOLUTE_URL
            )
            ->willReturn('https://example.test/en/miami/beach-house/42');

        $service = new URLService($router);
        $property = $this->createProperty('miami', 'beach-house', 42);

        $this->assertSame(
            'https://example.test/en/miami/beach-house/42',
            $service->generateCanonical($property)
        );
    }

    public function testIsRefererFromCurrentHost(): void
    {
        $service = new URLService($this->createMock(RouterInterface::class));

        $matching = Request::create('https://example.test/en/property/1');
        $matching->server->set('HTTP_REFERER', 'https://example.test/en/');
        $this->assertTrue($service->isRefererFromCurrentHost($matching));

        $missing = Request::create('https://example.test/en/property/1');
        $this->assertFalse($service->isRefererFromCurrentHost($missing));

        $otherHost = Request::create('https://example.test/en/property/1');
        $otherHost->server->set('HTTP_REFERER', 'https://evil.test/en/');
        $this->assertFalse($service->isRefererFromCurrentHost($otherHost));
    }

    private function createProperty(string $citySlug, string $slug, int $id = 1): Property
    {
        $city = $this->createMock(City::class);
        $city->method('getSlug')->willReturn($citySlug);

        $property = $this->createMock(Property::class);
        $property->method('getCity')->willReturn($city);
        $property->method('getSlug')->willReturn($slug);
        $property->method('getId')->willReturn($id);

        return $property;
    }
}
