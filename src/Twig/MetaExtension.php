<?php

declare(strict_types=1);

namespace App\Twig;

use App\Helper\MetaHelper;
use Twig\Attribute\AsTwigFilter;

readonly class MetaExtension
{
    public function __construct(private MetaHelper $metaHelper)
    {
    }

    #[AsTwigFilter(name: 'meta_description')]
    public function getMetaDescription(?string $description): string
    {
        return $this->metaHelper->getMetaDescription($description);
    }

    #[AsTwigFilter(name: 'og_description')]
    public function getOgDescription(?string $description): string
    {
        return $this->metaHelper->getMetaDescription($description, MetaHelper::OG_DESCRIPTION_LENGTH);
    }

    #[AsTwigFilter(name: 'og_title')]
    public function getOgTitle(?string $title): string
    {
        return $this->metaHelper->getOgTitle($title);
    }

    #[AsTwigFilter(name: 'meta_title')]
    public function getMetaTitle(?string $title, string $suffix): string
    {
        return $this->metaHelper->getMetaTitle($title, $suffix);
    }
}
