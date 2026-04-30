<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server_examples\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Definition\ResourceTemplateProviderDefinition;
use Drupal\mcp_server\Resource\CacheableResourceContent;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the MCP Resource Template Provider system integration.
 *
 * Validates plugin discovery, entity access control, JSON:API
 * serialization, and plugin-based configuration management.
 *
 * @group mcp_server_examples
 */
#[RunTestsInSeparateProcesses]
final class ResourceTemplateProviderSystemTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'node',
    'jsonapi',
    'serialization',
    'mcp_server',
    'mcp_server_examples',
    'field',
    'text',
    'filter',
    'tool',
    'simple_oauth',
    'consumers',
    'file',
    'image',
    'options',
  ];

  /**
   * The resource template provider manager.
   *
   * @var \Drupal\mcp_server\Plugin\ResourceTemplateProviderManager
   */
  private $resourceTemplateProviderManager;

  /**
   * Test user with view unpublished permission.
   *
   * @var \Drupal\user\Entity\User
   */
  private $editorUser;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('file');
    $this->installEntitySchema('consumer');
    $this->installEntitySchema('oauth2_scope');
    $this->installEntitySchema('oauth2_token');
    $this->installSchema('node', ['node_access']);
    $this->installConfig([
      'node',
      'jsonapi',
      'filter',
      'system',
      'simple_oauth',
      'tool',
    ]);

    NodeType::create([
      'type' => 'page',
      'name' => 'Basic page',
    ])->save();

    $anonymous_role = Role::create([
      'id' => 'anonymous',
      'label' => 'Anonymous User',
    ]);
    $anonymous_role->grantPermission('access content');
    $anonymous_role->save();

    $editor_role = Role::create([
      'id' => 'editor',
      'label' => 'Editor',
    ]);
    $editor_role->grantPermission('bypass node access');
    $editor_role->save();

    $this->editorUser = User::create([
      'name' => 'editor_user',
      'status' => 1,
    ]);
    $this->editorUser->addRole('editor');
    $this->editorUser->save();

    // Rebuild container to ensure plugin discovery works.
    $this->container->get('kernel')->rebuildContainer();

    $container = $this->container->get('kernel')->getContainer();
    $this->resourceTemplateProviderManager = $container
      ->get('plugin.manager.mcp_server.resource_template_provider');

    $this->resourceTemplateProviderManager->clearCachedDefinitions();
  }

  /**
   * Tests plugin discovery and instantiation.
   */
  public function testPluginDiscovery(): void {
    $definitions = $this->resourceTemplateProviderManager->getDefinitions();

    $this->assertArrayHasKey(
      'content_entity',
      $definitions,
      'ContentEntityResourceTemplate plugin is discovered',
    );

    $plugin_def = $definitions['content_entity'];
    $this->assertInstanceOf(
      ResourceTemplateProviderDefinition::class,
      $plugin_def,
    );
    $this->assertSame('content_entity', $plugin_def->id());
    $this->assertNotEmpty((string) $plugin_def->label);
    $this->assertContains('jsonapi', $plugin_def->module_dependencies);

    $plugin = $this->resourceTemplateProviderManager
      ->createInstance('content_entity');
    $this->assertInstanceOf(
      'Drupal\mcp_server\Plugin\ResourceTemplateProviderInterface',
      $plugin,
      'Plugin implements ResourceTemplateProviderInterface',
    );
  }

  /**
   * Tests entity type discovery.
   */
  public function testEntityDiscovery(): void {
    $plugin = $this->resourceTemplateProviderManager
      ->createInstance('content_entity');
    $resources = $plugin->getResources();

    $this->assertNotEmpty($resources, 'Plugin discovers content entities');

    $entity_types = array_filter(array_map(
      static function ($resource) {
        if (preg_match(
          '#drupal://entity/([^/]+)/#',
          $resource['uri'],
          $matches,
        )) {
          return $matches[1];
        }
        return NULL;
      },
      $resources,
    ));

    $this->assertContains(
      'node',
      $entity_types,
      'Node entity type discovered',
    );

    $node_resource = array_filter(
      $resources,
      static fn($r) => str_contains($r['uri'], 'drupal://entity/node/'),
    );
    $node_resource = reset($node_resource);
    $this->assertStringContainsString(
      'drupal://entity/node/',
      $node_resource['uri'],
    );
    $this->assertSame(
      'application/vnd.api+json',
      $node_resource['mimeType'],
    );
  }

  /**
   * Tests access control for published and unpublished nodes.
   */
  public function testAccessControl(): void {
    $published_node = Node::create([
      'type' => 'page',
      'title' => 'Published Node',
      'status' => 1,
    ]);
    $published_node->save();

    $unpublished_node = Node::create([
      'type' => 'page',
      'title' => 'Unpublished Node',
      'status' => 0,
    ]);
    $unpublished_node->save();

    $plugin = $this->resourceTemplateProviderManager
      ->createInstance('content_entity');

    $access = $plugin->checkAccess(
      "drupal://entity/node/{$published_node->id()}",
      User::getAnonymousUser(),
    );
    $this->assertTrue(
      $access->isAllowed(),
      'Anonymous user can access published node',
    );

    $access = $plugin->checkAccess(
      "drupal://entity/node/{$unpublished_node->id()}",
      User::getAnonymousUser(),
    );
    $this->assertFalse(
      $access->isAllowed(),
      'Anonymous user cannot access unpublished node',
    );

    $access = $plugin->checkAccess(
      "drupal://entity/node/{$unpublished_node->id()}",
      $this->editorUser,
    );
    $this->assertTrue(
      $access->isAllowed(),
      'Editor can access unpublished node',
    );

    $access = $plugin->checkAccess(
      'drupal://entity/node/99999',
      User::getAnonymousUser(),
    );
    $this->assertFalse(
      $access->isAllowed(),
      'Non-existent entity returns forbidden',
    );
  }

  /**
   * Tests JSON:API serialization structure.
   */
  public function testJsonApiSerialization(): void {
    $node = Node::create([
      'type' => 'page',
      'title' => 'Test JSON:API Node',
      'status' => 1,
    ]);
    $node->save();

    $plugin = $this->resourceTemplateProviderManager
      ->createInstance('content_entity');
    $content = $plugin->getResourceContent(
      "drupal://entity/node/{$node->id()}",
    );

    $this->assertInstanceOf(CacheableResourceContent::class, $content);
    $this->assertNotEmpty($content->metadata->getCacheTags(),
      'Entity cache tags are present in DTO metadata');

    $rawContent = $content->toResourceContents();
    $this->assertArrayHasKey('text', $rawContent);
    $parsed = json_decode(
      $rawContent['text'],
      TRUE,
      flags: JSON_THROW_ON_ERROR,
    );
    $this->assertArrayHasKey('data', $parsed, 'JSON:API has data key');

    $data = $parsed['data'];
    $this->assertArrayHasKey('type', $data);
    $this->assertArrayHasKey('id', $data);
    $this->assertArrayHasKey('attributes', $data);
    $this->assertSame('node--page', $data['type']);
    $this->assertArrayHasKey('title', $data['attributes']);
  }

  /**
   * Tests plugin configuration CRUD operations.
   */
  public function testPluginConfiguration(): void {
    $config = $this->container->get('config.factory')
      ->getEditable('mcp_server.resource_template_providers');

    $plugins = [
      [
        'id' => 'content_entity',
        'enabled' => TRUE,
        'configuration' => [],
      ],
    ];
    $config->set('plugins', $plugins)->save();

    $loaded = $this->container->get('config.factory')
      ->get('mcp_server.resource_template_providers');
    $loaded_plugins = $loaded->get('plugins');
    $this->assertNotEmpty($loaded_plugins);
    $this->assertSame('content_entity', $loaded_plugins[0]['id']);
    $this->assertTrue($loaded_plugins[0]['enabled']);

    $loaded_plugins[0]['enabled'] = FALSE;
    $config->set('plugins', $loaded_plugins)->save();
    $reloaded = $this->container->get('config.factory')
      ->get('mcp_server.resource_template_providers');
    $reloaded_plugins = $reloaded->get('plugins');
    $this->assertFalse($reloaded_plugins[0]['enabled']);

    $config->set('plugins', [])->save();
    $cleared = $this->container->get('config.factory')
      ->get('mcp_server.resource_template_providers');
    $this->assertEmpty($cleared->get('plugins'));
  }

  /**
   * Tests invalid URI handling.
   */
  public function testInvalidUriHandling(): void {
    $plugin = $this->resourceTemplateProviderManager
      ->createInstance('content_entity');

    $content = $plugin->getResourceContent('invalid://uri/format');
    $this->assertNull($content, 'Invalid URI returns null content');

    $access = $plugin->checkAccess(
      'invalid://uri/format',
      User::getAnonymousUser(),
    );
    $this->assertFalse(
      $access->isAllowed(),
      'Invalid URI returns forbidden access',
    );

    $content = $plugin->getResourceContent(
      'drupal://entity/nonexistent/123',
    );
    $this->assertNull(
      $content,
      'Non-existent entity type returns null content',
    );

    $access = $plugin->checkAccess(
      'drupal://entity/nonexistent/123',
      User::getAnonymousUser(),
    );
    $this->assertFalse(
      $access->isAllowed(),
      'Non-existent entity type returns forbidden',
    );
  }

  /**
   * Tests configuration validation.
   */
  public function testConfigurationValidation(): void {
    $config = $this->container->get('config.factory')
      ->getEditable('mcp_server.resource_template_providers');

    $plugins = [
      [
        'id' => 'content_entity',
        'enabled' => TRUE,
        'configuration' => [],
      ],
    ];
    $config->set('plugins', $plugins)->save();

    $loaded = $this->container->get('config.factory')
      ->get('mcp_server.resource_template_providers');
    $loaded_plugins = $loaded->get('plugins');
    $this->assertIsArray($loaded_plugins[0]['configuration']);
    $this->assertIsBool($loaded_plugins[0]['enabled']);
    $this->assertIsString($loaded_plugins[0]['id']);
  }

}
