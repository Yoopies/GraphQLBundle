<?php

namespace Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Field;

use Symfony\Contracts\Service\ServiceSubscriberInterface;
use Youshido\GraphQL\Execution\ResolveInfo;
use Youshido\GraphQL\Type\Scalar\StringType;
use Youshido\GraphQLBundle\Field\AbstractContainerAwareField;
use Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Service\Greeter;

/**
 * Subscriber reaching its services both through $this->container and $info.
 */
class GreetField extends AbstractContainerAwareField implements ServiceSubscriberInterface
{
    public static function getSubscribedServices(): array
    {
        return [
            Greeter::class,
            'greeter' => Greeter::class,
        ];
    }

    public function getType(): mixed
    {
        return new StringType();
    }

    public function resolve($value, array $args, ResolveInfo $info): mixed
    {
        return sprintf(
            '%s / %s',
            $this->container->get(Greeter::class)->greet('field'),
            $info->getContainer()->get('greeter')->greet('info')
        );
    }
}
