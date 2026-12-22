<?php

namespace Hgabka\Doctrine\TranslatableBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * This is the class that validates and merges configuration from your app/config files
 *
 * To learn more see {@link http://symfony.com/doc/current/cookbook/bundles/extension.html#cookbook-bundles-extension-config-class}
 */
readonly class Configuration implements ConfigurationInterface
{
    /**
     * {@inheritDoc}
     */
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('hgabka_doctrine_translatable');

        $treeBuilder->getRootNode()
            ->children()
                ->scalarNode('fallback_locale')->defaultValue('en')->end()
            ->end();

        return $treeBuilder;
    }
}
