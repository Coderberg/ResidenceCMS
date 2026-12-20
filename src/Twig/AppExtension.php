<?php

declare(strict_types=1);

namespace App\Twig;

use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Attribute\AsTwigFilter;

final readonly class AppExtension
{
    public function __construct(private TranslatorInterface $translator)
    {
    }

    #[AsTwigFilter(name: 'page')]
    public function showPageNumber(int|string $number = 1): string
    {
        return ($number > 1) ? ' - '.$this->translator->trans('page').' '.$number : '';
    }
}
