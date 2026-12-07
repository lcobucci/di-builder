<?php
declare(strict_types=1);

namespace Lcobucci\DependencyInjection\Testing;

use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\ServiceLocator;
use UnitEnum;

/** @internal */
final readonly class TestContainer implements ContainerInterface
{
    /** @param ServiceLocator<object> $privateServicesLocator */
    public function __construct(
        public ContainerInterface $container,
        private ServiceLocator $privateServicesLocator,
    ) {
    }

    public function get(string $id, int $invalidBehavior = self::EXCEPTION_ON_INVALID_REFERENCE): ?object
    {
        if (! $this->container->has($id) && $this->privateServicesLocator->has($id)) {
            return $this->privateServicesLocator->get($id);
        }

        return $this->container->get($id, $invalidBehavior);
    }

    public function has(string $id): bool
    {
        return $this->container->has($id) || $this->privateServicesLocator->has($id);
    }

    public function set(string $id, ?object $service): void
    {
        $this->container->set($id, $service);
    }

    public function initialized(string $id): bool
    {
        return $this->container->initialized($id);
    }

    public function getParameter(string $name): array|bool|string|int|float|UnitEnum|null
    {
        return $this->container->getParameter($name);
    }

    public function hasParameter(string $name): bool
    {
        return $this->container->hasParameter($name);
    }

    public function setParameter(string $name, array|bool|string|int|float|UnitEnum|null $value): void
    {
        $this->container->setParameter($name, $value);
    }
}
