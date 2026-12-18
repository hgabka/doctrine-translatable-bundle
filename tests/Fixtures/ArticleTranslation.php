<?php

namespace Hgabka\Doctrine\TranslatableBundle\Tests\Fixtures;

use Hgabka\Doctrine\Translatable\Annotation as Hgabka;
use Hgabka\Doctrine\Translatable\Entity\TranslationTrait;
use Hgabka\Doctrine\Translatable\TranslationInterface;

class ArticleTranslation implements TranslationInterface
{
    /**
     * @use TranslationTrait<Article>
     */
    use TranslationTrait;

    protected ?string $title = null;

    #[Hgabka\Translatable(targetEntity: Article::class)]
    private ?Article $translatable = null;
}
