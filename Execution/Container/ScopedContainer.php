<?php

namespace Youshido\GraphQLBundle\Execution\Container;

use Psr\Container\ContainerInterface as PsrContainerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface as SymfonyContainerInterface;
use Symfony\Component\DependencyInjection\Exception\LogicException;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Youshido\GraphQL\Execution\Container\ContainerInterface;

/**
 * Container handed to a field or type implementing ServiceSubscriberInterface:
 * it only knows the services returned by its getSubscribedServices() method,
 * plus the ones common to every subscriber.
 *
 * @see \Youshido\GraphQLBundle\DependencyInjection\CommonServiceSubscriber
 *
 * It implements both the GraphQL library and the Symfony container interfaces
 * so existing "$this->container->get()" and "$info->getContainer()->get()"
 * call sites keep working unchanged.
 */
class ScopedContainer implements ContainerInterface, SymfonyContainerInterface
{
    public function __construct(
        private readonly PsrContainerInterface $locator,
        private readonly ParameterBagInterface $parameterBag,
        private readonly ?PsrContainerInterface $commonLocator = null,
    ) {
    }

    public function get($id, int $invalidBehavior = self::EXCEPTION_ON_INVALID_REFERENCE): ?object
    {
        // The services a class subscribes to take precedence over the common ones
        if (!$this->locator->has($id) && true === $this->commonLocator?->has($id)) {
            return $this->commonLocator->get($id);
        }

        if (self::EXCEPTION_ON_INVALID_REFERENCE !== $invalidBehavior && !$this->locator->has($id)) {
            return null;
        }

        return $this->locator->get($id);
    }

    public function has($id): bool
    {
        return $this->locator->has($id) || true === $this->commonLocator?->has($id);
    }

    public function set($id, $value): void
    {
        throw new LogicException('Services cannot be set on a scoped GraphQL container.');
    }

    public function remove($id): void
    {
        throw new LogicException('Services cannot be removed from a scoped GraphQL container.');
    }

    public function initialized($id): bool
    {
        return $this->has($id);
    }

    public function getParameter($name): array|bool|string|int|float|\UnitEnum|null
    {
        return $this->parameterBag->get($name);
    }

    public function hasParameter($name): bool
    {
        return $this->parameterBag->has($name);
    }

    public function setParameter($name, $value): void
    {
        throw new LogicException('Parameters cannot be set on a scoped GraphQL container.');
    }
}
