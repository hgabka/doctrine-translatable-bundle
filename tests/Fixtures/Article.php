<?php

namespace Hgabka\Doctrine\TranslatableBundle\Tests\Fixtures;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Hgabka\Doctrine\Translatable\Annotation as Hgabka;
use Hgabka\Doctrine\Translatable\Entity\TranslatableTrait;
use Hgabka\Doctrine\Translatable\TranslatableInterface;

class Article implements TranslatableInterface
{
    /**
     * @use TranslatableTrait<ArticleTranslation>
     */
    use TranslatableTrait;

    /**
     * @var Collection<int|string, ArticleTranslation>
     */
    #[Hgabka\Translations(targetEntity: ArticleTranslation::class)]
    private Collection $translations;

    public function __construct()
    {
        $this->translations = new ArrayCollection();
    }
}
