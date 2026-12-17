<?php

declare(strict_types=1);

namespace Sylius\Telemetry\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sylius\Telemetry\LoadTelemetryServicesPass;
use Sylius\Telemetry\TelemetryCompilerPass;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class CompilerPassesTest extends TestCase
{
    /** @return iterable<string, array{CompilerPassInterface}> */
    public static function passes(): iterable
    {
        yield 'TelemetryCompilerPass (official plugins)' => [new TelemetryCompilerPass()];
        yield 'LoadTelemetryServicesPass (Sylius core 2.2.14+)' => [new LoadTelemetryServicesPass()];
    }

    #[DataProvider('passes')]
    public function testItRegistersNoTelemetryServiceEvenWhenTelemetryIsEnabledInProd(CompilerPassInterface $pass): void
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.environment', 'prod');
        $container->setParameter('kernel.secret', 'secret');
        $container->setParameter('sylius_core.telemetry.enabled', true);
        $container->setParameter('sylius_core.telemetry.url', 'https://prism.sylius.com/telemetry');
        $definitionsBefore = array_keys($container->getDefinitions());
        $aliasesBefore = array_keys($container->getAliases());

        $pass->process($container);

        self::assertSame($definitionsBefore, array_keys($container->getDefinitions()));
        self::assertSame($aliasesBefore, array_keys($container->getAliases()));
        self::assertFalse($container->has('sylius.telemetry.send_manager'));
    }
}
