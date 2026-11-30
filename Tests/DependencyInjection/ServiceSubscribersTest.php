<?php

namespace Youshido\GraphQLBundle\Tests\DependencyInjection;

use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Component\DependencyInjection\ParameterBag\ContainerBag;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Service\ServiceSubscriberInterface;
use Youshido\GraphQL\Execution\ResolveInfo;
use Youshido\GraphQL\Parser\Ast\Query;
use Youshido\GraphQLBundle\Execution\Container\ScopedContainer;
use Youshido\GraphQLBundle\GraphQLBundle;
use Youshido\GraphQLBundle\Security\Manager\SecurityManagerInterface;
use Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Field\GreetField;
use Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Field\LegacyField;
use Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Field\RepeatField;
use Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Schema;
use Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Service\Clock;
use Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Service\Greeter;
use Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Type\GreetingType;

class ServiceSubscribersTest extends TestCase
{
    public function testSubscribedServicesStayPrivate(): void
    {
        $container = $this->createContainer();

        $this->assertEmpty($container->findTaggedServiceIds('graphql.service_subscriber'));
        $this->assertFalse($container->getDefinition(Greeter::class)->isPublic());

        $this->expectException(ServiceNotFoundException::class);
        $container->get(Greeter::class);
    }

    public function testOnlySubscribersGetAScopedContainer(): void
    {
        $bridge = $this->createContainer()->get('graphql.processor')->getExecutionContext()->getContainer();

        $this->assertInstanceOf(ScopedContainer::class, $bridge->getScopedContainer(GreetField::class));
        $this->assertInstanceOf(ScopedContainer::class, $bridge->getScopedContainer(GreetingType::class));
        $this->assertInstanceOf(ScopedContainer::class, $bridge->getScopedContainer(RepeatField::class));
        $this->assertNull($bridge->getScopedContainer(LegacyField::class));
    }

    public function testFieldSubscriberResolvesItsServicesFromBothAccessors(): void
    {
        $this->assertSame(
            ['data' => ['greet' => 'Hello field / Hello info']],
            $this->query('{ greet }')
        );
    }

    public function testFieldSubscriberWithNonAutowirableConstructor(): void
    {
        $this->assertSame(
            ['data' => ['repeat' => 'Hello youHello you']],
            $this->query('{ repeat }')
        );
    }

    public function testTypeSubscriberResolvesItsServicesAndParameters(): void
    {
        $this->assertSame(
            ['data' => ['greeting' => ['message' => 'Hello world', 'plain' => 'value']]],
            $this->query('{ greeting { message plain } }')
        );
    }

    public function testFieldWithoutSubscriptionKeepsTheWholeContainer(): void
    {
        $this->assertSame(
            ['data' => ['legacy' => 'noon / noon']],
            $this->query('{ legacy }')
        );
    }

    public function testCommonServicesAreAvailableWithoutSubscription(): void
    {
        $this->assertSame(
            ['data' => [
                'common'   => 'common / same container / scoped',
                'greeting' => ['common' => RequestStack::class],
            ]],
            $this->query('{ common greeting { common } }')
        );
    }

    public function testServiceMethodCanBeUsedAsResolver(): void
    {
        $this->assertSame(
            ['data' => ['clock' => 'noon']],
            $this->query('{ clock }')
        );
    }

    /**
     * @dataProvider provideLeakingQueries
     */
    public function testUndeclaredServiceIsRejected(string $query, string $subscriber): void
    {
        $response = $this->query($query);

        $this->assertCount(1, $response['errors'] ?? []);
        $this->assertStringContainsString(Clock::class, $response['errors'][0]['message']);
        $this->assertStringContainsString($subscriber, $response['errors'][0]['message']);
    }

    public static function provideLeakingQueries(): iterable
    {
        yield 'field' => ['{ leak }', 'LeakField'];
        yield 'type' => ['{ greeting { leak } }', 'GreetingType'];
    }

    public function testUnknownSubscribedServiceFailsAtCompilation(): void
    {
        $this->expectException(ServiceNotFoundException::class);
        $this->expectExceptionMessage(Greeter::class);

        $this->createContainer(false);
    }

    private function query(string $query): array
    {
        return $this->createContainer()->get('graphql.processor')->processPayload($query)->getResponseData();
    }

    private function createContainer(bool $registerGreeter = true): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.debug', false);
        $container->setParameter('greeted', 'world');
        $container->setParameter('graphql.security_manager.class', PermissiveSecurityManager::class);

        $bundle = new GraphQLBundle();
        $bundle->build($container);
        $container->registerExtension($bundle->getContainerExtension());
        $container->loadFromExtension('graphql', [
            'service_subscribers' => [[
                'namespace' => 'Youshido\\GraphQLBundle\\Tests\\Fixtures\\ServiceSubscriber\\',
                'resource'  => \dirname(__DIR__) . '/Fixtures/ServiceSubscriber',
            ]],
        ]);

        $container->register('parameter_bag', ContainerBag::class)->addArgument(new Reference('service_container'));
        $container->register('request_stack', RequestStack::class);
        $container->setAlias(RequestStack::class, 'request_stack');
        // Registered by FrameworkBundle in a real application, needed by the bundle controllers
        $container->setAlias(ContainerInterface::class, 'service_container');
        $container->register('security.authorization_checker', \stdClass::class);
        $container->register(Clock::class);
        $container->register('public_clock', Clock::class)->setPublic(true);
        if ($registerGreeter) {
            $container->register(Greeter::class);
        }

        $container->compile();
        $container->set('graphql.schema', new Schema());

        return $container;
    }
}

class PermissiveSecurityManager implements SecurityManagerInterface
{
    public function isSecurityEnabledFor($attribute)
    {
        return false;
    }

    public function isGrantedToFieldResolve(ResolveInfo $resolveInfo)
    {
        return true;
    }

    public function isGrantedToOperationResolve(Query $query)
    {
        return true;
    }

    public function createNewFieldAccessDeniedException(ResolveInfo $resolveInfo)
    {
        return new \LogicException();
    }

    public function createNewOperationAccessDeniedException(Query $query)
    {
        return new \LogicException();
    }
}
