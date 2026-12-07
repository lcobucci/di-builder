<?php
declare(strict_types=1);

namespace Lcobucci\DependencyInjection;

use Lcobucci\DependencyInjection\Compiler\ParameterBag;
use Lcobucci\DependencyInjection\Config\ContainerConfiguration;
use Lcobucci\DependencyInjection\Testing\CreateWeakReferencesToNonPublicServices;
use Lcobucci\DependencyInjection\Testing\RemoveInlinedAndUnusedServices;
use Lcobucci\DependencyInjection\Testing\TestContainer;
use Symfony\Component\Config\ConfigCache;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder as SymfonyBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\ServiceLocator;

use function assert;
use function is_bool;

final readonly class ContainerBuilder implements Builder
{
    public function __construct(
        private ContainerConfiguration $config,
        private Generator $generator,
        private ParameterBag $parameterBag,
    ) {
        $this->setDefaultConfiguration();
    }

    /** @param class-string<SymfonyBuilder> $builderClass */
    public static function php(
        string $configurationFile,
        string $namespace,
        string $builderClass = SymfonyBuilder::class,
    ): self {
        return new self(
            new ContainerConfiguration($namespace),
            new Generators\Php($configurationFile, $builderClass),
            new ParameterBag(),
        );
    }

    /** @param class-string<SymfonyBuilder> $builderClass */
    public static function yaml(
        string $configurationFile,
        string $namespace,
        string $builderClass = SymfonyBuilder::class,
    ): self {
        return new self(
            new ContainerConfiguration($namespace),
            new Generators\Yaml($configurationFile, $builderClass),
            new ParameterBag(),
        );
    }

    /** @param class-string<SymfonyBuilder> $builderClass */
    public static function delegating(
        string $configurationFile,
        string $namespace,
        string $builderClass = SymfonyBuilder::class,
    ): self {
        return new self(
            new ContainerConfiguration($namespace),
            new Generators\Delegating($configurationFile, $builderClass),
            new ParameterBag(),
        );
    }

    /**
     * Configures the default parameters and appends the handler
     */
    private function setDefaultConfiguration(): void
    {
        $this->parameterBag->set('app.devmode', false);

        $this->config->addPass($this->parameterBag);
    }

    public function addFile(string $file): Builder
    {
        $this->config->addFile($file);

        return $this;
    }

    public function addPass(
        CompilerPassInterface $pass,
        string $type = PassConfig::TYPE_BEFORE_OPTIMIZATION,
        int $priority = self::DEFAULT_PRIORITY,
    ): Builder {
        $this->config->addPass($pass, $type, $priority);

        return $this;
    }

    /** @inheritDoc */
    public function addDelayedPass(
        string $className,
        array $constructArguments = [],
        string $type = PassConfig::TYPE_BEFORE_OPTIMIZATION,
        int $priority = self::DEFAULT_PRIORITY,
    ): Builder {
        $this->config->addDelayedPass($className, $constructArguments, $type, $priority);

        return $this;
    }

    /** @inheritDoc */
    public function addPackage(string $className, array $constructArguments = []): Builder
    {
        $this->config->addPackage($className, $constructArguments);

        return $this;
    }

    public function setProfileName(string $profileName): Builder
    {
        $this->config->setProfileName($profileName);

        return $this;
    }

    public function enableDebugging(): Builder
    {
        $this->parameterBag->set('app.devmode', true);

        return $this;
    }

    public function setDumpDir(string $dir): Builder
    {
        $this->config->setDumpDir($dir);

        return $this;
    }

    public function setParameter(string $name, mixed $value): Builder
    {
        $this->parameterBag->set($name, $value);

        return $this;
    }

    public function addPath(string $path): Builder
    {
        $this->config->addPath($path);

        return $this;
    }

    public function setBaseClass(string $class): Builder
    {
        $this->config->setBaseClass($class);

        return $this;
    }

    public function getContainer(): ContainerInterface
    {
        $debug = $this->parameterBag->get('app.devmode');
        assert(is_bool($debug));

        return $this->build($this->config, $debug);
    }

    public function getTestContainer(): ContainerInterface
    {
        $config = $this->config->withSubNamespace('Tests');
        $config->addPass(new CreateWeakReferencesToNonPublicServices(), PassConfig::TYPE_BEFORE_REMOVING, -50);
        $config->addPass(new RemoveInlinedAndUnusedServices(), PassConfig::TYPE_AFTER_REMOVING);

        $container = $this->build($config, true);

        $privateServices = $container->get(CreateWeakReferencesToNonPublicServices::LOCATOR_ID);
        assert($privateServices instanceof ServiceLocator);

        return new TestContainer($container, $privateServices);
    }

    private function build(ContainerConfiguration $config, bool $debug): ContainerInterface
    {
        $dumpFile = $config->getDumpFile();

        return $this->generator->generate($config, new ConfigCache($dumpFile, $debug));
    }
}
