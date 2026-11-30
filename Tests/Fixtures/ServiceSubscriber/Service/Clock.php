<?php

namespace Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Service;

class Clock
{
    public function now(): string
    {
        return 'noon';
    }
}
