<?php

namespace Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Field;

use Symfony\Contracts\Service\ServiceSubscriberInterface;
use Youshido\GraphQL\Execution\ResolveInfo;
use Youshido\GraphQL\Type\Scalar\StringType;
use Youshido\GraphQLBundle\Field\AbstractContainerAwareField;
use Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Service\Clock;
use Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Service\Greeter;

/**
 * Subscriber requesting a service it did not declare.
 */
class LeakField extends AbstractContainerAwareField implements ServiceSubscriberInterface
{
    public static function getSubscribedServices(): array
    {
        return [Greeter::class];
    }

    public function getType(): mixed
    {
        return new StringType();
    }

    public function resolve($value, array $args, ResolveInfo $info): mixed
    {
        return $this->container->get(Clock::class)->now();
    }
}
