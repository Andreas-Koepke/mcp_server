<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Functional;

use Drupal\Component\Serialization\Json;
use Drupal\Tests\BrowserTestBase;
use Drupal\mcp_server\Entity\McpToolConfig;

/**
 * Tests OAuth resource metadata endpoint.
 *
 * @group mcp_server
 */
final class ResourceMetadataTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'mcp_server',
    'tool',
    'simple_oauth',
    'simple_oauth_server_metadata',
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * Tests metadata endpoint without scopes.
   */
  public function testMetadataWithoutScopes(): void {
    $this->drupalGet('/.well-known/oauth-protected-resource');
    $this->assertSession()->statusCodeEquals(200);

    $content = $this->getSession()->getPage()->getContent();
    $metadata = Json::decode($content);

    $this->assertIsArray($metadata);
    $this->assertArrayHasKey('resource', $metadata);

    // No scopes should be present.
    if (isset($metadata['scopes_supported'])) {
      $this->assertEmpty($metadata['scopes_supported']);
    }
  }

  /**
   * Tests metadata endpoint with MCP scopes.
   */
  public function testMetadataWithScopes(): void {
    // Create tool configs with scopes.
    McpToolConfig::create([
      'id' => 'tool1',
      'tool_id' => 'tool1',
      'status' => TRUE,
      'authentication_mode' => 'required',
      'scopes' => ['content:read', 'content:write'],
    ])->save();

    McpToolConfig::create([
      'id' => 'tool2',
      'tool_id' => 'tool2',
      'status' => TRUE,
      'authentication_mode' => 'required',
      'scopes' => ['widget:delete'],
    ])->save();

    $this->drupalGet('/.well-known/oauth-protected-resource');
    $this->assertSession()->statusCodeEquals(200);

    $content = $this->getSession()->getPage()->getContent();
    $metadata = Json::decode($content);

    $this->assertArrayHasKey('scopes_supported', $metadata);

    $scopes = $metadata['scopes_supported'];
    $this->assertContains('content:read', $scopes);
    $this->assertContains('content:write', $scopes);
    $this->assertContains('widget:delete', $scopes);
  }

  /**
   * Tests RFC 9728 compliance.
   */
  public function testRfc9728Compliance(): void {
    $this->drupalGet('/.well-known/oauth-protected-resource');
    $this->assertSession()->statusCodeEquals(200);

    $content = $this->getSession()->getPage()->getContent();
    $metadata = Json::decode($content);

    // Required fields per RFC 9728.
    $this->assertArrayHasKey('resource', $metadata);

    // Optional but expected fields.
    if (isset($metadata['scopes_supported'])) {
      $this->assertIsArray($metadata['scopes_supported']);
      foreach ($metadata['scopes_supported'] as $scope) {
        $this->assertIsString($scope);
      }
    }
  }

}
