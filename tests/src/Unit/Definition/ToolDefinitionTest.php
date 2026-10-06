<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Unit\Definition;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\mcp_server\Attribute\Tool;
use Drupal\mcp_server\Definition\ToolDefinition;
use Drupal\mcp_server\Plugin\Discovery\WireSafeDerivativeDiscoveryDecorator;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the derivative clone a deriver builds from a base ToolDefinition.
 *
 * @group mcp_server
 * @coversDefaultClass \Drupal\mcp_server\Definition\ToolDefinition
 */
#[Group('mcp_server')]
#[CoversClass(ToolDefinition::class)]
final class ToolDefinitionTest extends UnitTestCase {

  /**
   * A derivative overrides every per-record field and inherits the rest.
   */
  public function testWithDerivativeOverridesPerRecordFields(): void {
    $base = $this->createBase();
    $label = new TranslatableMarkup('Entity list');
    $description = new TranslatableMarkup('Lists entities of a type.');

    $derivative = $base->withDerivative(
      derivativeId: 'entity_list',
      label: $label,
      toolId: 'tool_belt_entity_list',
      mcpToolConfigId: 'entity_list',
      description: $description,
      inputSchema: ['type' => 'object', 'properties' => ['type' => ['type' => 'string']]],
      outputSchema: ['type' => 'object', 'properties' => ['ids' => ['type' => 'array']]],
      readOnly: TRUE,
      destructive: FALSE,
      idempotent: TRUE,
    );

    $this->assertSame('tool_api' . WireSafeDerivativeDiscoveryDecorator::SEPARATOR . 'entity_list', $derivative->id());
    $this->assertSame('tool_belt_entity_list', $derivative->toolId);
    $this->assertSame('entity_list', $derivative->mcpToolConfigId);
    $this->assertSame($label, $derivative->label);
    $this->assertSame($description, $derivative->description);
    $this->assertSame(['type' => ['type' => 'string']], $derivative->inputSchema['properties']);
    $this->assertSame(['ids' => ['type' => 'array']], $derivative->outputSchema['properties']);
    $this->assertTrue($derivative->readOnly);
    $this->assertFalse($derivative->destructive);
    $this->assertTrue($derivative->idempotent);

    // Fields a deriver cannot override come from the base, and the clone is
    // no longer derivable itself.
    $this->assertSame($base->getClass(), $derivative->getClass());
    $this->assertSame('mcp_server_tool_bridge', $derivative->getProvider());
    $this->assertSame(['tool'], $derivative->module_dependencies);
    $this->assertFalse($derivative->openWorld);
    $this->assertNull($derivative->getDeriver());
  }

  /**
   * Omitted overrides keep the base values; only the label is always new.
   */
  public function testWithDerivativeKeepsBaseValuesWhenNotOverridden(): void {
    $base = $this->createBase();
    $label = new TranslatableMarkup('Plain');

    $derivative = $base->withDerivative(derivativeId: 'plain', label: $label);

    $this->assertSame($label, $derivative->label);
    $this->assertSame($base->description, $derivative->description);
    $this->assertSame($base->inputSchema, $derivative->inputSchema);
    $this->assertNull($derivative->outputSchema);
    $this->assertFalse($derivative->readOnly);
    $this->assertTrue($derivative->destructive);
    $this->assertFalse($derivative->idempotent);
    $this->assertNull($derivative->toolId);
    $this->assertNull($derivative->mcpToolConfigId);
  }

  /**
   * Builds a base definition shaped like the bridge's ToolApi plugin.
   */
  private function createBase(): ToolDefinition {
    $base = new ToolDefinition(
      id: 'tool_api',
      label: new TranslatableMarkup('Tool API'),
      description: new TranslatableMarkup('Bridges a Tool API tool.'),
      module_dependencies: ['tool'],
      deriver: 'Drupal\mcp_server_tool_bridge\Plugin\Derivative\McpToolConfigDeriver',
      inputSchema: ['type' => 'object', 'properties' => []],
      openWorld: FALSE,
    );
    $base->setClass('Drupal\mcp_server_tool_bridge\Plugin\mcp_server\Tool\ToolApi');
    $base->setProvider('mcp_server_tool_bridge');
    return $base;
  }

  /**
   * Metadata survives attributes and can be inherited, replaced, or cleared.
   */
  public function testMetadataInheritanceAndOverride(): void {
    $meta = ['ui' => ['resourceUri' => 'ui://test/app'], 'test/custom' => 7];
    $label = new TranslatableMarkup('Test app');
    $attribute = new Tool('app', $label, $label, meta: $meta);
    $attribute->setClass(self::class);
    $attribute->setProvider('mcp_server_test');
    $base = $attribute->get();

    $this->assertSame($meta, $base->meta);
    $this->assertSame($meta, $base->withDerivative('inherited', $label)->meta);
    $this->assertSame($meta, $base->withDerivative('null', $label, meta: NULL)->meta);
    $this->assertSame([], $base->withDerivative('cleared', $label, meta: [])->meta);
    $override = ['ui' => ['resourceUri' => 'ui://test/other']];
    $this->assertSame($override, $base->withDerivative('replaced', $label, meta: $override)->meta);
    $this->assertSame($meta, $base->meta);
    $plain = new Tool('plain', $label, $label);
    $plain->setClass(self::class);
    $this->assertSame([], $plain->get()->meta);
  }

}
