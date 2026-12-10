<?php

namespace Hgabka\Doctrine\TranslatableBundle\DependencyInjection;

use Exception;
use Hgabka\Doctrine\Translatable\EventListener\TranslatableListener;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader;

/**
 * This is the class that loads and manages your bundle configuration
 *
 * To learn more see {@link http://symfony.com/doc/current/cookbook/bundles/extension.html}
 */
class HgabkaDoctrineTranslatableExtension extends Extension
{
    /**
     * @throws Exception
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $config = $this->processConfiguration(new Configuration(), $configs);

        $loader = new Loader\YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');

        $container->getDefinition(TranslatableListener::class)
                  ->addMethodCall('setCurrentLocale', [$config['fallback_locale']])
                  ->addMethodCall('setFallbackLocale', [$config['fallback_locale']]);

        $this->loadSonata($container, $loader);
    }

    /**
     * Load the Sonata configuration, if Sonata is installed
     *
     * @throws Exception
     */
    private function loadSonata(ContainerBuilder $container, Loader\YamlFileLoader $loader): void
    {
        /** @var array<string, class-string> $bundles */
        $bundles = $container->getParameter('kernel.bundles');

        if (!isset($bundles['SonataDoctrineORMAdminBundle'])) {
            return; // Sonata not installed
        }

        $loader->load('sonata.yaml');
    }
}
