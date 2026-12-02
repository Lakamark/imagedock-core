<?php

declare(strict_types=1);

namespace ImageDock\Tests\Application;

use ImageDock\Core\Application\ImageDockApplication;
use ImageDock\Core\DTO\Variant\VariantDefinition;
use ImageDock\Core\Exception\Engine\UnknownEngineException;
use ImageDock\Tests\Support\Application\ApplicationTestCase;
use Random\RandomException;

final class EngineConfigurationTest extends ApplicationTestCase
{
    /**
     * @throws RandomException
     */
    public function testRejectsUnknownEngineName(): void
    {
        $config = $this->createApplicationConfig(engine: 'wtf');

        try {
            ImageDockApplication::fromConfig(
                config: $config,
                variantDefinitions: [
                    'thumbnail' => new VariantDefinition(maxWidth: 120, maxHeight: 120),
                ],
            );
        } catch (UnknownEngineException $exception) {
            $this->assertSame('wtf', $exception->engineName);

            return;
        }

        $this->fail('Expected the application to reject the unknown engine.');
    }

    public function testListsBuiltInEngineNames(): void
    {
        $this->assertSame(
            ['gd'],
            ImageDockApplication::getBuiltInEngineNames(),
        );
    }
}
