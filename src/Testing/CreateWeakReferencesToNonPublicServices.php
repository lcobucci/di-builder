<?php
declare(strict_types=1);

namespace Lcobucci\DependencyInjection\Testing;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Reference;

use function array_key_exists;

/** @internal */
final class CreateWeakReferencesToNonPublicServices implements CompilerPassInterface
{
    public const string LOCATOR_ID = '_test.private_services_locator';

    public function process(ContainerBuilder $container): void
    {
        $privateServices = [];

        $definitions = $container->getDefinitions();

        foreach ($definitions as $id => $definition) {
            if (
                $id !== '' && $id[0] !== '.'
                && ! $definition->isPublic()
                && ! $definition->hasErrors()
                && ! $definition->isAbstract()
            ) {
                $privateServices[$id] = new Reference($id, ContainerInterface::IGNORE_ON_UNINITIALIZED_REFERENCE);
            }
        }

        foreach ($container->getAliases() as $id => $alias) {
            if ($id === '' || $id[0] === '.' || $alias->isPublic()) {
                continue;
            }

            $target = (string) $alias;

            if (
                array_key_exists($target, $definitions)
                && ! $definitions[$target]->hasErrors()
                && ! $definitions[$target]->isAbstract()
            ) {
                $privateServices[$id] = new Reference($target, ContainerInterface::IGNORE_ON_UNINITIALIZED_REFERENCE);
            }
        }

        $locatorId = (string) ServiceLocatorTagPass::register($container, $privateServices);
        $container->setDefinition(self::LOCATOR_ID, $container->getDefinition($locatorId))->setPublic(true);
        $container->removeDefinition($locatorId);
    }
}
