<?php

namespace Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Field;

use Symfony\Contracts\Service\ServiceSubscriberInterface;
use Youshido\GraphQL\Execution\ResolveInfo;
use Youshido\GraphQL\Type\Scalar\StringType;
use Youshido\GraphQLBundle\Field\AbstractContainerAwareField;
use Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Service\Greeter;

/**
 * Subscriber whose constructor cannot be autowired.
 */
class RepeatField extends AbstractContainerAwareField implements ServiceSubscriberInterface
{
    public function __construct(private readonly int $times)
    {
        parent::__construct();
    }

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
        return str_repeat($this->container->get(Greeter::class)->greet('you'), $this->times);
    }
}
