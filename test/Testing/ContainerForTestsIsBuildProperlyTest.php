<?php
declare(strict_types=1);

namespace Lcobucci\DependencyInjection\Testing;

use Lcobucci\DependencyInjection\Compiler;
use Lcobucci\DependencyInjection\Config\ContainerConfiguration;
use Lcobucci\DependencyInjection\ContainerBuilder;
use Lcobucci\DependencyInjection\GeneratesDumpDirectory;
use Lcobucci\DependencyInjection\Generator;
use Lcobucci\DependencyInjection\Generators\Yaml;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\DependencyInjection\ContainerInterface;

#[PHPUnit\CoversClass(TestContainer::class)]
#[PHPUnit\CoversClass(RemoveInlinedAndUnusedServices::class)]
#[PHPUnit\CoversClass(CreateWeakReferencesToNonPublicServices::class)]
#[PHPUnit\CoversClass(ContainerBuilder::class)]
#[PHPUnit\UsesClass(Compiler::class)]
#[PHPUnit\UsesClass(Compiler\ParameterBag::class)]
#[PHPUnit\UsesClass(ContainerConfiguration::class)]
#[PHPUnit\UsesClass(Generator::class)]
#[PHPUnit\UsesClass(Yaml::class)]
final class ContainerForTestsIsBuildProperlyTest extends TestCase
{
    use GeneratesDumpDirectory;

    #[PHPUnit\Test]
    public function allNonInlinedOrRemovedServicesAreAccessibleOnTheTestContainer(): void
    {
        $container = ContainerBuilder::yaml(__FILE__, __NAMESPACE__)
            ->addFile(__DIR__ . '/../fixtures/for-test-container.yaml')
            ->setDumpDir($this->dumpDirectory)
            ->getTestContainer();

        // public services
        self::assertInstanceOf(stdClass::class, $container->get('testing3'));

        $usesRef = $container->get(UsesReference::class);
        self::assertInstanceOf(UsesReference::class, $usesRef);

        // private services
        $referenceForTests = $container->get(TestingReference::class);
        self::assertInstanceOf(TestingReference::class, $referenceForTests);
        self::assertSame($referenceForTests->testing1, $container->get('testing1'));
        self::assertSame($referenceForTests->testing2, $container->get('testing2'));

        // private alias
        self::assertSame($referenceForTests, $container->get('my_testing_stuff'));

        // unused services and aliases
        self::assertNull($container->get('unused_service', ContainerInterface::IGNORE_ON_INVALID_REFERENCE));
        self::assertNull($container->get('unused_alias', ContainerInterface::IGNORE_ON_INVALID_REFERENCE));

        // abstract service
        self::assertNull($container->get('abstract_service', ContainerInterface::IGNORE_ON_INVALID_REFERENCE));
    }
}
