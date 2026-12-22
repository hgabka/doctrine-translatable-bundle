<?php

namespace Hgabka\Doctrine\TranslatableBundle\DependencyInjection\Compiler;

use Hgabka\Doctrine\Translatable\Mapping\Driver\DoctrineAdapter;
use Metadata\Driver\DriverChain;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
use Symfony\Component\DependencyInjection\Exception\ParameterNotFoundException;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Compile the driverchain
 *
 * @author Sander Marechal
 */
readonly class DriverChainCompilerPass implements CompilerPassInterface
{
    /**
     * {@inheritDoc}
     *
     * @throws InvalidArgumentException
     * @throws ParameterNotFoundException
     * @throws ServiceNotFoundException
     */
    public function process(ContainerBuilder $container): void
    {
        $driver = $container->getDefinition(DriverChain::class);

        /** @var array<string, string> $managers */
        $managers = $container->getParameter('doctrine.entity_managers');

        foreach ($managers as $name => $manager) {
            $adapter = new Definition(
                'Metadata\\Driver\\DriverInterface',
                [
                    new Reference(sprintf('doctrine.orm.%s_metadata_driver', $name)),
                ]
            );

            $adapter->setFactory([DoctrineAdapter::class, 'fromMetadataDriver']);

            $driver->addMethodCall('addDriver', [$adapter]);
        }
    }
}
