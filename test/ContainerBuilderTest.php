<?php
declare(strict_types=1);

namespace Lcobucci\DependencyInjection;

use Lcobucci\DependencyInjection\Compiler\ParameterBag;
use Lcobucci\DependencyInjection\Config\ContainerConfiguration;
use Lcobucci\DependencyInjection\Config\Package;
use Lcobucci\DependencyInjection\Generators\Yaml;
use Lcobucci\DependencyInjection\Testing\CreateWeakReferencesToNonPublicServices;
use Lcobucci\DependencyInjection\Testing\RemoveInlinedAndUnusedServices;
use Lcobucci\DependencyInjection\Testing\TestContainer;
use PHPUnit\Framework\Attributes as PHPUnit;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\ConfigCache;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder as SymfonyBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Component\DependencyInjection\ServiceLocator;

use function iterator_to_array;

#[PHPUnit\CoversClass(ContainerBuilder::class)]
#[PHPUnit\UsesClass(ParameterBag::class)]
#[PHPUnit\UsesClass(ContainerConfiguration::class)]
#[PHPUnit\UsesClass(Generator::class)]
#[PHPUnit\UsesClass(Yaml::class)]
#[PHPUnit\UsesClass(TestContainer::class)]
final class ContainerBuilderTest extends TestCase
{
    private ContainerConfiguration $config;
    private ParameterBag $parameterBag;

    #[PHPUnit\Before]
    public function configureDependencies(): void
    {
        $this->config       = new ContainerConfiguration('Me\\MyApp');
        $this->parameterBag = new ParameterBag();
    }

    #[PHPUnit\Test]
    #[PHPUnit\DataProvider('supportedFormats')]
    public function namedConstructorsShouldSimplifyTheObjectCreation(
        string $method,
        Generator $generator,
        string $builderClass = SymfonyBuilder::class,
    ): void {
        $expected = new ContainerBuilder(
            new ContainerConfiguration('Lcobucci\\DependencyInjection'),
            $generator,
            new ParameterBag(),
        );

        // @phpstan-ignore-next-line
        self::assertEquals($expected, ContainerBuilder::$method(__FILE__, __NAMESPACE__, $builderClass));
    }

    /** @return iterable<string, array{string, Generator, 2?: class-string<SymfonyBuilder>}> */
    public static function supportedFormats(): iterable
    {
        yield 'yaml' => ['yaml', new Generators\Yaml(__FILE__)];
        yield 'php' => ['php', new Generators\Php(__FILE__)];
        yield 'delegating' => ['delegating', new Generators\Delegating(__FILE__)];

        yield 'yaml with custom builder' => [
            'yaml',
            new Generators\Yaml(__FILE__, CustomContainerBuilderForTests::class),
            CustomContainerBuilderForTests::class,
        ];

        yield 'php with custom builder' => [
            'php',
            new Generators\Php(__FILE__, CustomContainerBuilderForTests::class),
            CustomContainerBuilderForTests::class,
        ];

        yield 'delegating with custom builder' => [
            'delegating',
            new Generators\Delegating(__FILE__, CustomContainerBuilderForTests::class),
            CustomContainerBuilderForTests::class,
        ];
    }

    #[PHPUnit\Test]
    public function constructShouldReceiveTheDependenciesAsArguments(): void
    {
        new ContainerBuilder($this->config, self::createStub(Generator::class), $this->parameterBag);

        self::assertNotSame([], iterator_to_array($this->config->getPassList()));
        self::assertFalse($this->parameterBag->get('app.devmode'));
    }

    #[PHPUnit\Test]
    public function addFileShouldAppendANewFileOnTheListAndReturnSelf(): void
    {
        $builder = new ContainerBuilder($this->config, self::createStub(Generator::class), $this->parameterBag);

        self::assertSame($builder, $builder->addFile('test'));
        self::assertContains('test', $this->config->getFiles());
    }

    #[PHPUnit\Test]
    public function addPassShouldAppendANewHandlerOnTheListAndReturnSelf(): void
    {
        $builder = new ContainerBuilder($this->config, self::createStub(Generator::class), $this->parameterBag);
        $pass    = self::createStub(CompilerPassInterface::class);

        self::assertSame($builder, $builder->addPass($pass));
        self::assertContains([$pass, PassConfig::TYPE_BEFORE_OPTIMIZATION, 0], $this->config->getPassList());
    }

    #[PHPUnit\Test]
    public function addDelayedPassShouldAppendANewHandlerOnTheListAndReturnSelf(): void
    {
        $builder = new ContainerBuilder($this->config, self::createStub(Generator::class), $this->parameterBag);
        $pass    = self::createStub(CompilerPassInterface::class)::class;

        self::assertSame($builder, $builder->addDelayedPass($pass));
        self::assertContains([[$pass, []], PassConfig::TYPE_BEFORE_OPTIMIZATION, 0], $this->config->getPassList());
    }

    #[PHPUnit\Test]
    public function addPackageShouldAppendANewHandlerOnTheListAndReturnSelf(): void
    {
        $builder = new ContainerBuilder($this->config, self::createStub(Generator::class), $this->parameterBag);
        $module  = self::createStub(Package::class);

        self::assertSame($builder, $builder->addPackage($module::class));
        self::assertEquals([$module], $this->config->getPackages());
    }

    #[PHPUnit\Test]
    public function setDumpDirShouldChangeTheConfigureAndReturnSelf(): void
    {
        $builder = new ContainerBuilder($this->config, self::createStub(Generator::class), $this->parameterBag);

        self::assertSame($builder, $builder->setDumpDir('test'));
        self::assertEquals('test', $this->config->getDumpDir());
    }

    #[PHPUnit\Test]
    public function addPathShouldAppendANewPathOnTheListAndReturnSelf(): void
    {
        $builder = new ContainerBuilder($this->config, self::createStub(Generator::class), $this->parameterBag);

        self::assertSame($builder, $builder->addPath('test'));
        self::assertContains('test', $this->config->getPaths());
    }

    #[PHPUnit\Test]
    public function setBaseClassShouldConfigureTheBaseClassAndReturnSelf(): void
    {
        $builder = new ContainerBuilder($this->config, self::createStub(Generator::class), $this->parameterBag);

        self::assertSame($builder, $builder->setBaseClass('Test'));
        self::assertEquals('\\Test', $this->config->getBaseClass());
    }

    #[PHPUnit\Test]
    public function enableDebuggingShouldChangeTheParameterAndReturnSelf(): void
    {
        $builder = new ContainerBuilder($this->config, self::createStub(Generator::class), $this->parameterBag);

        self::assertSame($builder, $builder->enableDebugging());
        self::assertTrue($this->parameterBag->get('app.devmode'));
    }

    #[PHPUnit\Test]
    public function setParameterShouldConfigureTheParameterAndReturnSelf(): void
    {
        $builder = new ContainerBuilder($this->config, self::createStub(Generator::class), $this->parameterBag);

        self::assertSame($builder, $builder->setParameter('test', 1));
        self::assertEquals(1, $this->parameterBag->get('test'));
    }

    #[PHPUnit\Test]
    public function getContainerShouldGenerateAndReturnTheContainer(): void
    {
        $generator = $this->createMock(Generator::class);

        $builder   = new ContainerBuilder($this->config, $generator, $this->parameterBag);
        $container = self::createStub(ContainerInterface::class);

        $generator->expects(self::once())
                  ->method('generate')
                  ->with($this->config, new ConfigCache($this->config->getDumpFile(), false))
                  ->willReturn($container);

        self::assertSame($container, $builder->getContainer());
    }

    #[PHPUnit\Test]
    public function getTestContainerShouldGenerateAndReturnTheContainer(): void
    {
        $generator = $this->createMock(Generator::class);

        $builder   = new ContainerBuilder($this->config, $generator, $this->parameterBag);
        $container = self::createStub(ContainerInterface::class);
        $container->method('get')->willReturnCallback(static fn (string $service) => match ($service) {
            CreateWeakReferencesToNonPublicServices::LOCATOR_ID => new ServiceLocator([]),
            default => throw new ServiceNotFoundException($service)
        });

        $config = new ContainerConfiguration('Me\\MyApp\\Tests');
        $config->addPass($this->parameterBag);
        $config->addPass(new CreateWeakReferencesToNonPublicServices(), PassConfig::TYPE_BEFORE_REMOVING, -50);
        $config->addPass(new RemoveInlinedAndUnusedServices(), PassConfig::TYPE_AFTER_REMOVING);

        $cacheConfig = new ConfigCache($config->getDumpFile(), true);

        $generator->expects(self::once())
                  ->method('generate')
                  ->with($config, $cacheConfig)
                  ->willReturn($container);

        $containerForTests = $builder->getTestContainer();

        self::assertInstanceOf(TestContainer::class, $containerForTests);
        self::assertSame($container, $containerForTests->container);

        $compilerPasses = iterator_to_array($this->config->getPassList());
        self::assertCount(1, $compilerPasses);
        self::assertSame($this->parameterBag, $compilerPasses[0][0]);
    }

    #[PHPUnit\Test]
    public function profileNameShouldBeConfigurable(): void
    {
        $builder = new ContainerBuilder($this->config, self::createStub(Generator::class), $this->parameterBag);
        $builder->setProfileName('testing');

        self::assertSame('testing', $this->config->profileName());
    }
}
