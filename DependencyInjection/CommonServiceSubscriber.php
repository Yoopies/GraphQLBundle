<?php

namespace Youshido\GraphQLBundle\DependencyInjection;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Contracts\Service\ServiceSubscriberInterface;

/**
 * Declares the services available to every field and type implementing
 * ServiceSubscriberInterface, on top of the ones it subscribes to.
 *
 * The list is the one Symfony gives to its controllers (router, request_stack,
 * security.authorization_checker, security.token_storage, form.factory, twig...).
 *
 * This class is never instantiated: it only lets Symfony build the locator.
 */
final class CommonServiceSubscriber implements ServiceSubscriberInterface
{
    public static function getSubscribedServices(): array
    {
        return AbstractController::getSubscribedServices();
    }
}
