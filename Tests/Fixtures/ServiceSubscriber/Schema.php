<?php

namespace Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber;

use Youshido\GraphQL\Config\Schema\SchemaConfig;
use Youshido\GraphQL\Schema\AbstractSchema;
use Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Field\GreetField;
use Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Field\LeakField;
use Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Field\LegacyField;
use Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Field\RepeatField;
use Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Type\GreetingType;

class Schema extends AbstractSchema
{
    public function build(SchemaConfig $config): void
    {
        $config->getQuery()->addFields([
            'greet'    => new GreetField(),
            'leak'     => new LeakField(),
            'legacy'   => new LegacyField(),
            'repeat'   => new RepeatField(2),
            'greeting' => [
                'type'    => new GreetingType(),
                'resolve' => static fn () => ['plain' => 'value'],
            ],
        ]);
    }
}
