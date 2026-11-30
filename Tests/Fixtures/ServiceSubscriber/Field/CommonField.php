<?php

namespace Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Field;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Service\ServiceSubscriberInterface;
use Youshido\GraphQL\Execution\ResolveInfo;
use Youshido\GraphQL\Field\AbstractField;
use Youshido\GraphQL\Type\Scalar\StringType;
use Youshido\GraphQLBundle\DependencyInjection\ContainerAwareTrait;
use Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Service\Clock;

/**
 * Subscriber which is not container aware by inheritance: it gets the
 * container from a trait and only uses a service common to all subscribers.
 */
class CommonField extends AbstractField implements ServiceSubscriberInterface
{
    use ContainerAwareTrait;

    public static function getSubscribedServices(): array
    {
        return [];
    }

    public function getType(): mixed
    {
        return new StringType();
    }

    public function resolve($value, array $args, ResolveInfo $info): mixed
    {
        return sprintf(
            '%s / %s / %s',
            $this->container->get('request_stack') instanceof RequestStack ? 'common' : 'missing',
            $this->container === $info->getContainer() ? 'same container' : 'distinct containers',
            $this->container->has(Clock::class) ? 'leak' : 'scoped'
        );
    }
}
