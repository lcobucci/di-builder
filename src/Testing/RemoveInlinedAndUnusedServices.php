<?php
declare(strict_types=1);

namespace Lcobucci\DependencyInjection\Testing;

use Symfony\Component\DependencyInjection\Argument\ServiceClosureArgument;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

use function assert;

/** @internal */
final class RemoveInlinedAndUnusedServices implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (! $container->hasDefinition(CreateWeakReferencesToNonPublicServices::LOCATOR_ID)) {
            return;
        }

        $locatorDefinition = $container->getDefinition(CreateWeakReferencesToNonPublicServices::LOCATOR_ID);

        /** @var array<string, ServiceClosureArgument> $map */
        $map = $locatorDefinition->getArgument(0);

        foreach ($map as $id => $argument) {
            $reference = $argument->getValues()[0];
            assert($reference instanceof Reference);

            $target = (string) $reference;

            if (! $container->hasDefinition($target)) {
                unset($map[$id]);

                continue;
            }

            $argument->setValues([new Reference($target)]);
        }

        $locatorDefinition->replaceArgument(0, $map);
    }
}
