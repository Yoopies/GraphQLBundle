<?php

namespace Youshido\GraphQLBundle\DependencyInjection;

use Psr\Container\ContainerInterface;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Contracts\Service\ServiceSubscriberInterface;
use Youshido\GraphQLBundle\DependencyInjection\Compiler\GraphQlServiceSubscribersPass;

/**
 * This is the class that loads and manages your bundle configuration
 *
 * To learn more see {@link http://symfony.com/doc/current/cookbook/bundles/extension.html}
 */
class GraphQLExtension extends Extension
{
    private array $config = [];

    /**
     * {@inheritdoc}
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $this->config  = $this->processConfiguration($configuration, $configs);

        $preparedHeaders = [];
        $headers         = $this->config['response']['headers'] ?: $this->getDefaultHeaders();
        foreach ($headers as $header) {
            $preparedHeaders[$header['name']] = $header['value'];
        }

        $container->setParameter('graphql.response.headers', $preparedHeaders);
        $container->setParameter('graphql.schema_class', $this->config['schema_class']);
        $container->setParameter('graphql.schema_service', $this->config['schema_service']);
        $container->setParameter('graphql.logger', $this->config['logger']);
        $container->setParameter('graphql.max_complexity', $this->config['max_complexity']);
        $container->setParameter('graphql.response.json_pretty', $this->config['response']['json_pretty']);

        $container->setParameter('graphql.security.guard_config', [
            'field'     => $this->config['security']['guard']['field'],
            'operation' => $this->config['security']['guard']['operation']
        ]);

        $container->setParameter('graphql.security.black_list', $this->config['security']['black_list']);
        $container->setParameter('graphql.security.white_list', $this->config['security']['white_list']);

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');

        foreach ($this->config['service_subscribers'] as $source) {
            $this->registerServiceSubscribers($container, $source['namespace'], $source['resource']);
        }

        if ($this->config['service_subscribers']) {
            $this->registerServiceSubscriber($container, CommonServiceSubscriber::class);
        }
    }

    /**
     * Registers a placeholder definition for every concrete class of the given
     * PSR-4 location implementing ServiceSubscriberInterface, so that Symfony
     * builds the service locator matching its getSubscribedServices() method.
     *
     * @see GraphQlServiceSubscribersPass
     */
    private function registerServiceSubscribers(ContainerBuilder $container, string $namespace, string $resource): void
    {
        // Classes are discovered in a throwaway builder: ids of the main container must stay untouched
        $discovery = new ContainerBuilder();
        new PhpFileLoader($discovery, new FileLocator())->registerClasses(new Definition(), $namespace, $resource);

        foreach ($discovery->getResources() as $discoveryResource) {
            $container->addResource($discoveryResource);
        }

        foreach (array_keys($discovery->getDefinitions()) as $class) {
            if (!is_subclass_of($class, ServiceSubscriberInterface::class) || new \ReflectionClass($class)->isAbstract()) {
                continue;
            }

            $this->registerServiceSubscriber($container, $class);
        }
    }

    private function registerServiceSubscriber(ContainerBuilder $container, string $class): void
    {
        // Symfony swaps this reference for the one of the locator dedicated to the subscriber
        $container->register(GraphQlServiceSubscribersPass::TAG . '.' . $class, $class)
            ->setProperty(GraphQlServiceSubscribersPass::LOCATOR_PROPERTY, new Reference(ContainerInterface::class))
            ->setAutowired(true)
            ->addTag('container.service_subscriber')
            ->addTag(GraphQlServiceSubscribersPass::TAG);
    }

    private function getDefaultHeaders()
    {
        return [
            ['name' => 'Access-Control-Allow-Origin', 'value' => '*'],
            ['name' => 'Access-Control-Allow-Headers', 'value' => 'Content-Type'],
        ];
    }

    public function getAlias(): string
    {
        return "graphql";
    }
}
