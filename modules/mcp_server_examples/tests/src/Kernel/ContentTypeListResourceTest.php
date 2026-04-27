<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server_examples\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Resource\CacheableResourceContent;
use Drupal\mcp_server_examples\Plugin\ResourceProvider\ContentTypeListResource;
use Drupal\node\Entity\NodeType;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests ContentTypeListResource behavior.
 *
 * Only exercises the provider's own logic (URI matching, JSON payload, access
 * gating). Framework plumbing (plugin manager, config loader) is covered by
 * core tests.
 *
 * @group mcp_server_examples
 */
#[Group('mcp_server_examples')]
#[RunTestsInSeparateProcesses]
final class ContentTypeListResourceTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'node',
    'field',
    'text',
    'filter',
    'tool',
    'mcp_server',
    'mcp_server_examples',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['node', 'filter', 'system']);

    NodeType::create([
      'type' => 'article',
      'name' => 'Article',
      'description' => 'Use articles for news and blogs.',
    ])->save();
    NodeType::create(['type' => 'page', 'name' => 'Basic page'])->save();
  }

  /**
   * Runs the resource metadata, content, and access assertions.
   */
  public function testContentTypeListResource(): void {
    $plugin = $this->createPlugin();
    $this->assertResourceList($plugin);
    $this->assertResourceContentForKnownUri($plugin);
    $this->assertResourceContentForUnknownUriIsNull($plugin);
    $this->assertAccessGating($plugin);
  }

  /**
   * Asserts getResources() returns a single entry with expected metadata.
   */
  private function assertResourceList(ContentTypeListResource $plugin): void {
    $resources = $plugin->getResources();
    $this->assertCount(1, $resources);
    $this->assertSame('drupal://content-types', $resources[0]['uri']);
    $this->assertSame('content_type_list', $resources[0]['name']);
    $this->assertSame('application/json', $resources[0]['mimeType']);
  }

  /**
   * Asserts getResourceContent() for the known URI returns correct JSON.
   */
  private function assertResourceContentForKnownUri(ContentTypeListResource $plugin): void {
    $content = $plugin->getResourceContent('drupal://content-types');
    $this->assertInstanceOf(CacheableResourceContent::class, $content);
    $this->assertContains('node_type_list', $content->metadata->getCacheTags());
    $this->assertContains('user.permissions', $content->metadata->getCacheContexts());

    $raw = $content->toResourceContents();
    $this->assertSame('drupal://content-types', $raw['uri']);
    $this->assertSame('application/json', $raw['mimeType']);

    $payload = json_decode($raw['text'], TRUE, flags: JSON_THROW_ON_ERROR);
    $this->assertIsArray($payload);
    $ids = array_column($payload, 'id');
    $this->assertSame(['article', 'page'], $ids);
    $article = $payload[0];
    $this->assertSame('Article', $article['label']);
    $this->assertSame('Use articles for news and blogs.', $article['description']);
  }

  /**
   * Asserts getResourceContent() for any other URI returns NULL.
   */
  private function assertResourceContentForUnknownUriIsNull(ContentTypeListResource $plugin): void {
    $this->assertNull($plugin->getResourceContent('drupal://not-here'));
  }

  /**
   * Asserts checkAccess() gates on the 'access content' permission.
   */
  private function assertAccessGating(ContentTypeListResource $plugin): void {
    $anonymous_role = Role::create([
      'id' => 'anonymous',
      'label' => 'Anonymous',
    ]);
    $anonymous_role->save();

    $reader_role = Role::create(['id' => 'reader', 'label' => 'Reader']);
    $reader_role->grantPermission('access content');
    $reader_role->save();

    $reader = User::create(['name' => 'reader', 'status' => 1]);
    $reader->addRole('reader');
    $reader->save();

    $this->assertFalse(
      $plugin->checkAccess('drupal://content-types', User::getAnonymousUser())
        ->isAllowed(),
    );
    $this->assertTrue(
      $plugin->checkAccess('drupal://content-types', $reader)->isAllowed(),
    );
    $this->assertFalse(
      $plugin->checkAccess('drupal://elsewhere', $reader)->isAllowed(),
    );
  }

  /**
   * Builds a ContentTypeListResource via the plugin manager.
   */
  private function createPlugin(): ContentTypeListResource {
    $manager = $this->container
      ->get('plugin.manager.mcp_server.resource_provider');
    $plugin = $manager->createInstance(
      'content_type_list',
      ['enabled' => TRUE],
    );
    assert($plugin instanceof ContentTypeListResource);
    return $plugin;
  }

}
