<?php

namespace Youshido\GraphQLBundle\Tests\Fixtures\ServiceSubscriber\Service;

class Greeter
{
    public function greet(string $name): string
    {
        return 'Hello ' . $name;
    }
}
