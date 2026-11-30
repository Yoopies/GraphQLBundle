<?php

namespace Youshido\GraphQLBundle\Execution;

use Psr\Log\LoggerInterface;
use Youshido\GraphQL\Execution\Context\ExecutionContextInterface;
use Youshido\GraphQL\Execution\Processor as BaseProcessor;
use Youshido\GraphQL\Execution\ResolveInfo;
use Youshido\GraphQL\Field\AbstractField;
use Youshido\GraphQL\Field\Field;
use Youshido\GraphQL\Field\FieldInterface;
use Youshido\GraphQL\Parser\Ast\Field as AstField;
use Youshido\GraphQL\Parser\Ast\Interfaces\FieldInterface as AstFieldInterface;
use Youshido\GraphQL\Parser\Ast\Query;
use Youshido\GraphQL\Parser\Ast\Query as AstQuery;
use Youshido\GraphQL\Type\TypeService;
use Youshido\GraphQL\Exception\ResolveException;
use Youshido\GraphQLBundle\DependencyInjection\ContainerAwareInterface;
use Youshido\GraphQLBundle\Execution\Container\ScopedContainer;
use Youshido\GraphQLBundle\Execution\Container\SymfonyContainer;
use Youshido\GraphQLBundle\Event\ResolveEvent;
use Youshido\GraphQLBundle\Security\Manager\SecurityManagerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class Processor extends BaseProcessor
{

    /** @var  LoggerInterface */
    private $logger;

    /** @var  SecurityManagerInterface */
    private $securityManager;

    /** @var EventDispatcherInterface */
    private $eventDispatcher;

    /** @var \WeakMap<FieldInterface, class-string|false>|null */
    private ?\WeakMap $resolverClasses = null;

    /**
     * Constructor.
     *
     * @param ExecutionContextInterface $executionContext
     * @param EventDispatcherInterface $eventDispatcher
     */
    public function __construct(ExecutionContextInterface $executionContext, EventDispatcherInterface $eventDispatcher)
    {
        $this->executionContext = $executionContext;
        $this->eventDispatcher = $eventDispatcher;

        parent::__construct($executionContext->getSchema());
    }

    /**
     * @param SecurityManagerInterface $securityManger
     *
     * @return Processor
     */
    public function setSecurityManager(SecurityManagerInterface $securityManger)
    {
        $this->securityManager = $securityManger;

        return $this;
    }

    public function processPayload($payload, $variables = [], array $reducers = []): static
    {
        if ($this->logger) {
            $this->logger->debug(sprintf('GraphQL query: %s', $payload), (array)$variables);
        }

        return parent::processPayload($payload, $variables);
    }

    protected function resolveQuery(Query $query): array
    {
        $this->assertClientHasOperationAccess($query);

        return parent::resolveQuery($query);
    }

    private function dispatchResolveEvent(ResolveEvent $event, $name){
        $this->eventDispatcher->dispatch($event, $name);
    }

    protected function doResolve(FieldInterface $field, AstFieldInterface $ast, $parentValue = null): mixed
    {
        /** @var AstQuery|AstField $ast */
        $arguments = $this->parseArgumentsValues($field, $ast);
        $astFields = $ast instanceof AstQuery ? $ast->getFields() : [];

        $event = new ResolveEvent($field, $astFields);
        $this->dispatchResolveEvent($event, 'graphql.pre_resolve');

        $resolveInfo = $this->createResolveInfo($field, $astFields);
        $this->assertClientHasFieldAccess($resolveInfo);

        $container = $this->executionContext->getContainer();

        // Resolvers declared by a service subscriber only see the services it subscribed to
        $resolverClass = $this->getResolverClass($field);
        if (null !== $resolverClass && null !== $scopedContainer = $this->getScopedContainer($container, $resolverClass)) {
            $resolveInfo->setContainer($scopedContainer);
        }

        // Also check the legacy Symfony interface (removed in Symfony 7.0) by name for BC
        if ($field instanceof ContainerAwareInterface
            || in_array('Symfony\Component\DependencyInjection\ContainerAwareInterface', class_implements($field), true)
        ) {
            /** @var $field ContainerAwareInterface */
            $field->setContainer($this->getScopedContainer($container, $field::class) ?? $container->getSymfonyContainer());
        }

        // Read from the raw config: a "['@service', 'method']" reference is not a PHP callable
        if (($field instanceof AbstractField) && ($resolveFunc = $field->getConfig()->get('resolve'))) {
            if ($this->isServiceReference($resolveFunc)) {
                $service = substr($resolveFunc[0], 1);
                $method  = $resolveFunc[1];
                if (!$this->executionContext->getContainer()->has($service)) {
                    throw new ResolveException(sprintf('Resolve service "%s" not found for field "%s"', $service, $field->getName()));
                }

                $serviceInstance = $this->executionContext->getContainer()->get($service);

                if (!method_exists($serviceInstance, $method)) {
                    throw new ResolveException(sprintf('Resolve method "%s" not found in "%s" service for field "%s"', $method, $service, $field->getName()));
                }

                $result = $serviceInstance->$method($parentValue, $arguments, $resolveInfo);
            } else {
                $result = $resolveFunc($parentValue, $arguments, $resolveInfo);
            }
        } elseif ($field instanceof Field) {
            $result = TypeService::getPropertyValue($parentValue, $field->getName());
        } else {
            $result = $field->resolve($parentValue, $arguments, $resolveInfo);
        }

        $event = new ResolveEvent($field, $astFields, $result);
        $this->dispatchResolveEvent($event, 'graphql.post_resolve');
        return $event->getResolvedValue();
    }

    private function assertClientHasOperationAccess(Query $query)
    {
        if ($this->securityManager->isSecurityEnabledFor(SecurityManagerInterface::RESOLVE_ROOT_OPERATION_ATTRIBUTE)
            && !$this->securityManager->isGrantedToOperationResolve($query)
        ) {
            throw $this->securityManager->createNewOperationAccessDeniedException($query);
        }
    }

    private function assertClientHasFieldAccess(ResolveInfo $resolveInfo)
    {
        if ($this->securityManager->isSecurityEnabledFor(SecurityManagerInterface::RESOLVE_FIELD_ATTRIBUTE)
            && !$this->securityManager->isGrantedToFieldResolve($resolveInfo)
        ) {
            throw $this->securityManager->createNewFieldAccessDeniedException($resolveInfo);
        }
    }


    /**
     * Returns the class declaring the resolver of the given field: the field
     * itself when it has a resolve() method, the type (or field) in which the
     * resolve closure of an inline field has been written otherwise.
     */
    private function getResolverClass(FieldInterface $field): ?string
    {
        $this->resolverClasses ??= new \WeakMap();

        if (!isset($this->resolverClasses[$field])) {
            $resolveFunc = $field instanceof AbstractField ? $field->getConfig()->get('resolve') : null;

            if ($resolveFunc instanceof \Closure) {
                $owner = (new \ReflectionFunction($resolveFunc))->getClosureThis();
            } elseif (is_array($resolveFunc) && is_object($resolveFunc[0] ?? null)) {
                $owner = $resolveFunc[0];
            } elseif (null === $resolveFunc && !$field instanceof Field) {
                $owner = $field;
            } else {
                $owner = null;
            }

            // false is stored for resolvers without owner, as isset() does not tell null apart
            $this->resolverClasses[$field] = null !== $owner ? $owner::class : false;
        }

        return $this->resolverClasses[$field] ?: null;
    }

    private function getScopedContainer(mixed $container, string $class): ?ScopedContainer
    {
        return $container instanceof SymfonyContainer ? $container->getScopedContainer($class) : null;
    }

    private function isServiceReference($resolveFunc)
    {
        return is_array($resolveFunc) && count($resolveFunc) == 2 && is_string($resolveFunc[0]) && strpos($resolveFunc[0], '@') === 0;
    }

    public function setLogger($logger = null)
    {
        $this->logger = $logger;
    }
}
