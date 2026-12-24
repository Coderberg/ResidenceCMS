<?php

declare(strict_types=1);

namespace App\Controller\Admin\Settings;

use App\Repository\SettingsRepository;
use App\Service\Admin\SettingsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

abstract class AbstractSettingsController extends AbstractController
{
    public function __construct(
        protected SettingsRepository $repository,
        protected SettingsService $service,
    ) {
    }

    /**
     * Read settings on each request so Doctrine entities stay managed in worker mode.
     *
     * @return array<string, mixed>
     */
    protected function loadSettings(): array
    {
        return $this->repository->findAllAsArray();
    }
}
