<?php

declare(strict_types=1);

namespace Sylius\Telemetry;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Sylius core (2.2.14 and newer) registers this pass in SyliusCoreBundle::build().
 * The real pass loads the telemetry services. This one does nothing, so no telemetry
 * service is registered and no data is collected or sent.
 */
final class LoadTelemetryServicesPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        // noop
    }
}
