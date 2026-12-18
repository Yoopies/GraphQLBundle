<?php

namespace Youshido\GraphQLBundle\Tests\Execution;

use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ParameterBag\ContainerBag;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\RequestStack;
use Youshido\GraphQLBundle\Event\ResolveEvent;
use Youshido\GraphQLBundle\GraphQLBundle;
use Youshido\GraphQLBundle\Tests\DependencyInjection\PermissiveSecurityManager;
use Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Schema;
use Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Service\Clock;

class ResolveEventsTest extends TestCase
{
    public function testEventsWithoutListenerAreNotDispatched(): void
    {
        $container = $this->createContainer();

        $this->assertSame(['data' => ['clock' => 'noon']], $this->query($container, '{ clock }'));
        $this->assertSame([], $container->get('graphql.event_dispatcher')->dispatched);
    }

    public function testEventsWithListenerAreDispatched(): void
    {
        $container  = $this->createContainer();
        $dispatcher = $container->get('graphql.event_dispatcher');
        $dispatcher->addListener('graphql.post_resolve', static function (ResolveEvent $event): void {
            $event->setResolvedValue(strtoupper($event->getResolvedValue()));
        });

        $this->assertSame(['data' => ['clock' => 'NOON']], $this->query($container, '{ clock }'));
        $this->assertSame(['graphql.post_resolve'], $dispatcher->dispatched);
    }

    private function query(ContainerBuilder $container, string $query): array
    {
        return $container->get('graphql.processor')->processPayload($query)->getResponseData();
    }

    private function createContainer(): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.debug', false);
        $container->setParameter('graphql.security_manager.class', PermissiveSecurityManager::class);

        $bundle = new GraphQLBundle();
        $bundle->build($container);
        $container->registerExtension($bundle->getContainerExtension());
        $container->loadFromExtension('graphql', []);

        $container->register('parameter_bag', ContainerBag::class)->addArgument(new Reference('service_container'));
        $container->register('request_stack', RequestStack::class);
        $container->setAlias(ContainerInterface::class, 'service_container');
        $container->register('security.authorization_checker', \stdClass::class);
        $container->register('public_clock', Clock::class)->setPublic(true);

        $container->addCompilerPass(new class implements CompilerPassInterface {
            public function process(ContainerBuilder $container): void
            {
                $container->getDefinition('graphql.event_dispatcher')
                    ->setClass(RecordingEventDispatcher::class)
                    ->setPublic(true);
            }
        });

        $container->compile();
        $container->set('graphql.schema', new Schema());

        return $container;
    }
}

class RecordingEventDispatcher extends EventDispatcher
{
    public array $dispatched = [];

    public function dispatch(object $event, ?string $eventName = null): object
    {
        $this->dispatched[] = $eventName;

        return parent::dispatch($event, $eventName);
    }
}
