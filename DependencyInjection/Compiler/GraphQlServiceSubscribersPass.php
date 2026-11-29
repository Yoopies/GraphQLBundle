<?php

namespace Youshido\GraphQLBundle\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Collects the service locators built by Symfony for the GraphQL fields and
 * types implementing ServiceSubscriberInterface (registered by GraphQLExtension
 * under the "graphql.service_subscriber" tag) and hands them, indexed by class
 * name, to the container bridge used at resolve time.
 *
 * Fields and types are instantiated with "new" by the schema, never by the
 * container, so the placeholder definitions are dropped once their locator is
 * known.
 */
class GraphQlServiceSubscribersPass implements CompilerPassInterface
{
    public const TAG = 'graphql.service_subscriber';

    /**
     * Property of the placeholder definitions holding a reference to the PSR
     * container, replaced by Symfony's ResolveServiceSubscribersPass with a
     * reference to the locator of the subscriber.
     */
    public const LOCATOR_PROPERTY = 'graphqlServiceLocator';

    public function process(ContainerBuilder $container): void
    {
        $locators = [];

        foreach (array_keys($container->findTaggedServiceIds(self::TAG)) as $id) {
            $definition = $container->getDefinition($id);

            $locators[$definition->getClass()] = $definition->getProperties()[self::LOCATOR_PROPERTY];

            $container->removeDefinition($id);
        }

        if (!$locators || !$container->hasDefinition('graphql.symfony_container_bridge')) {
            return;
        }

        $container->getDefinition('graphql.symfony_container_bridge')->addMethodCall('setServiceSubscriberLocators', [
            ServiceLocatorTagPass::register($container, $locators),
            new Reference('parameter_bag'),
        ]);
    }
}
