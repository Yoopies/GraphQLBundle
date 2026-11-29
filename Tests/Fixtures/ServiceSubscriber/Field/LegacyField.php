<?php

namespace Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Field;

use Youshido\GraphQL\Execution\ResolveInfo;
use Youshido\GraphQL\Type\Scalar\StringType;
use Youshido\GraphQLBundle\Field\AbstractContainerAwareField;

/**
 * Field which is not a subscriber: it keeps receiving the whole container.
 */
class LegacyField extends AbstractContainerAwareField
{
    public function getType(): mixed
    {
        return new StringType();
    }

    public function resolve($value, array $args, ResolveInfo $info): mixed
    {
        return sprintf(
            '%s / %s',
            $this->container->get('public_clock')->now(),
            $info->getContainer()->get('public_clock')->now()
        );
    }
}
