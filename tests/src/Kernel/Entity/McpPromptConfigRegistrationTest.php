<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Kernel\Entity;

use Drupal\KernelTests\KernelTestBase;
use Drupal\mcp_server\Entity\McpPromptConfig;
use Drupal\Tests\mcp_server\Kernel\Traits\RequestTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tests prompt config changes reach prompts/list on the next request.
 *
 * McpServerFactory loads prompt configs from storage on every server build,
 * so a saved, disabled, or deleted prompt must show on the next request
 * without any cache clearing in between (#3585938).
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
#[RunTestsInSeparateProcesses]
final class McpPromptConfigRegistrationTest extends KernelTestBase {

  use RequestTrait;
  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected bool $usesSuperUserAccessPolicy = FALSE;

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'mcp_server'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installConfig(['mcp_server']);
    $this->setUpCurrentUser([], ['access mcp server']);
  }

  /**
   * Tests saving, disabling, and deleting a prompt config.
   */
  public function testPromptConfigChangesReachPromptsList(): void {
    $prompt = McpPromptConfig::create([
      'id' => 'about_us',
      'label' => 'About us',
      'title' => 'About us',
      'description' => 'Summarizes the About us page.',
      'status' => TRUE,
      'arguments' => [],
      'messages' => [
        [
          'role' => 'user',
          'content' => [['type' => 'text', 'text' => 'Summarize the About us page.']],
        ],
      ],
    ]);
    $prompt->save();
    $this->assertSame(['about_us'], $this->listPromptNames());

    $prompt->disable()->save();
    $this->assertSame([], $this->listPromptNames());

    $prompt->enable()->save();
    $this->assertSame(['about_us'], $this->listPromptNames());

    $prompt->delete();
    $this->assertSame([], $this->listPromptNames());
  }

  /**
   * Returns the prompt names a fresh session lists.
   *
   * @return list<string>
   *   The names from prompts/list.
   */
  private function listPromptNames(): array {
    $initialized = $this->doRequest($this->buildJsonRpcRequest('initialize', [
      'protocolVersion' => '2025-06-18',
      'capabilities' => [],
      'clientInfo' => ['name' => 'prompt-registration', 'version' => '1.0'],
    ]));
    $session_id = $initialized->headers->get('Mcp-Session-Id');
    $this->assertNotEmpty($session_id);

    $response = $this->doRequest($this->buildJsonRpcRequest('prompts/list', [], $session_id));
    $this->assertSame(Response::HTTP_OK, $response->getStatusCode(), (string) $response->getContent());
    $body = json_decode((string) $response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
    return array_column($body['result']['prompts'], 'name');
  }

}
