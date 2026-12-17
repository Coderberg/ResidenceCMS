<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\City;
use App\Repository\FilterRepository;
use App\Transformer\RequestToArrayTransformer;
use Knp\Component\Pager\Pagination\PaginationInterface;
use Symfony\Component\HttpFoundation\Request;

final readonly class CityService
{
    public function __construct(
        private RequestToArrayTransformer $transformer,
        private FilterRepository $repository,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function getSearchParams(Request $request, City $city): array
    {
        $searchParams = $this->transformer->transform($request);
        $searchParams['city'] = $city->getId();

        return $searchParams;
    }

    /**
     * @param array<string, mixed> $searchParams
     *
     * @return PaginationInterface<int, mixed>
     */
    public function getProperties(array $searchParams): PaginationInterface
    {
        return $this->repository->findByFilter($searchParams);
    }

    /**
     * @param array<string, mixed> $siteOptions
     *
     * @return array<string, mixed>
     */
    public function decorateOptions(array $siteOptions, City $city): array
    {
        $siteOptions['title'] = $city->getTitle() ?? $siteOptions['title'];
        $siteOptions['meta_title'] = $city->getMetaTitle() ?? $city->getName();
        $siteOptions['meta_description'] = $city->getMetaDescription() ?? $siteOptions['meta_description'];

        return $siteOptions;
    }
}
