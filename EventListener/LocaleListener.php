<?php

namespace Hgabka\Doctrine\TranslatableBundle\EventListener;

use Hgabka\Doctrine\Translatable\EventListener\TranslatableListener;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;

/**
 * Inject current locale in the TranslatableListener
 *
 * @see EventSubscriberInterface
 */
#[AsEventListener(priority: 10)]
readonly class LocaleListener
{
    public function __construct(private TranslatableListener $translatableListener)
    {
    }

    /**
     * Set request locale
     */
    public function __invoke(RequestEvent $event): void
    {
        $this->translatableListener->setCurrentLocale($event->getRequest()->getLocale());
    }
}
