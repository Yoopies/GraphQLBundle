<?php

namespace Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Type;

use Symfony\Contracts\Service\ServiceSubscriberInterface;
use Youshido\GraphQL\Config\Object\ObjectTypeConfig;
use Youshido\GraphQL\Execution\ResolveInfo;
use Youshido\GraphQL\Type\Object\AbstractObjectType;
use Youshido\GraphQL\Type\Scalar\StringType;
use Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Service\Clock;
use Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Service\Greeter;

/**
 * Type subscriber: its resolvers are closures and only get the container from $info.
 */
class GreetingType extends AbstractObjectType implements ServiceSubscriberInterface
{
    public static function getSubscribedServices(): array
    {
        return [Greeter::class];
    }

    public function build(ObjectTypeConfig $config): void
    {
        $config->addFields([
            'message' => [
                'type'    => new StringType(),
                'resolve' => function ($value, array $args, ResolveInfo $info) {
                    return $info->getContainer()->get(Greeter::class)->greet($info->getContainer()->getParameter('greeted'));
                },
            ],
            'leak' => [
                'type'    => new StringType(),
                'resolve' => fn ($value, array $args, ResolveInfo $info) => $info->getContainer()->get(Clock::class)->now(),
            ],
            'common' => [
                'type'    => new StringType(),
                'resolve' => fn ($value, array $args, ResolveInfo $info) => $info->getContainer()->get('request_stack')::class,
            ],
            'plain' => new StringType(),
        ]);
    }
}
