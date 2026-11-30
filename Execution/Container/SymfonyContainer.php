<?php
/**
 * This file is a part of PhpStorm project.
 *
 * @author Alexandr Viniychuk <a@viniychuk.com>
 * created: 9/23/16 10:08 PM
 */

namespace Youshido\GraphQLBundle\Execution\Container;


use Psr\Container\ContainerInterface as PsrContainerInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Youshido\GraphQL\Execution\Container\ContainerInterface;
use Youshido\GraphQLBundle\DependencyInjection\CommonServiceSubscriber;
use Youshido\GraphQLBundle\DependencyInjection\ContainerAwareInterface;
use Youshido\GraphQLBundle\DependencyInjection\ContainerAwareTrait;

class SymfonyContainer implements ContainerInterface, ContainerAwareInterface
{
    use ContainerAwareTrait;

    private ?PsrContainerInterface $subscriberLocators = null;

    private ?ParameterBagInterface $parameterBag = null;

    /** @var array<class-string, ScopedContainer|null> */
    private array $scopedContainers = [];

    public function get($id)
    {
        return $this->container->get($id);
    }

    public function set($id, $value)
    {
        $this->container->set($id, $value);
        return $this;
    }

    public function remove($id)
    {
        throw new \RuntimeException('Remove method is not available for Symfony container');
    }

    public function has($id)
    {
        return $this->container->has($id);
    }

    public function initialized($id)
    {
        return $this->container->initialized($id);
    }

    public function setParameter($name, $value)
    {
        $this->container->setParameter($name, $value);
        return $this;
    }

    public function getParameter($name)
    {
        return $this->container->getParameter($name);
    }

    public function hasParameter($name)
    {
        return $this->container->hasParameter($name);
    }

    /**
     * Exists temporarily for ContainerAwareField that is to be removed in 1.5
     * @return mixed
     */
    public function getSymfonyContainer()
    {
        return $this->container;
    }

    /**
     * @param PsrContainerInterface $locators service locators indexed by service subscriber class name
     */
    public function setServiceSubscriberLocators(PsrContainerInterface $locators, ParameterBagInterface $parameterBag): void
    {
        $this->subscriberLocators = $locators;
        $this->parameterBag       = $parameterBag;
        $this->scopedContainers   = [];
    }

    /**
     * Returns the container restricted to the services subscribed by the given
     * class, or null when the class is not a registered service subscriber.
     */
    public function getScopedContainer(string $class): ?ScopedContainer
    {
        if (!array_key_exists($class, $this->scopedContainers)) {
            $this->scopedContainers[$class] = null !== $this->subscriberLocators && $this->subscriberLocators->has($class)
                ? new ScopedContainer(
                    $this->subscriberLocators->get($class),
                    $this->parameterBag,
                    $this->subscriberLocators->has(CommonServiceSubscriber::class) ? $this->subscriberLocators->get(CommonServiceSubscriber::class) : null,
                )
                : null;
        }

        return $this->scopedContainers[$class];
    }

}