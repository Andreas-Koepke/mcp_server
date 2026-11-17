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
 * Tests which prompt configs reach prompts/list on the next request.
 *
 * McpServerFactory loads prompt configs from storage on every server build,
 * so a saved, disabled, or deleted prompt must show on the next request
 * without any cache clearing in between (#3585938). The same build skips
 * every prompt for an account without the prompts permission (#3585960).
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
    $this->setUpCurrentUser([], [
      'access mcp server',
      'access mcp server prompts',
    ]);
  }

  /**
   * Tests saving, disabling, and deleting a prompt config.
   */
  public function testPromptConfigChangesReachPromptsList(): void {
    $prompt = $this->createAboutUsPrompt();
    $this->assertSame(['about_us'], $this->listPromptNames());

    $prompt->disable()->save();
    $this->assertSame([], $this->listPromptNames());

    $prompt->enable()->save();
    $this->assertSame(['about_us'], $this->listPromptNames());

    $prompt->delete();
    $this->assertSame([], $this->listPromptNames());
  }

  /**
   * Tests an account without the prompts permission gets no prompts.
   */
  public function testPromptsPermissionGatesListAndGet(): void {
    $this->createAboutUsPrompt();

    $this->setCurrentUser($this->createUser(['access mcp server']));
    $this->assertSame([], $this->listPromptNames());
    $session_id = $this->initializeSession();
    $hidden = $this->callMcp('prompts/get', ['name' => 'about_us'], $session_id);
    $unknown = $this->callMcp('prompts/get', ['name' => 'no_such_prompt'], $session_id);
    $this->assertArrayNotHasKey('result', $hidden);
    $this->assertArrayHasKey('error', $hidden);
    // A hidden prompt must not be told apart from one that does not exist.
    $this->assertSame($unknown['error']['code'], $hidden['error']['code']);

    $this->setCurrentUser($this->createUser([
      'access mcp server',
      'access mcp server prompts',
    ]));
    $session_id = $this->initializeSession();
    $allowed = $this->callMcp('prompts/get', ['name' => 'about_us'], $session_id);
    $this->assertArrayNotHasKey('error', $allowed);
    $this->assertSame(
      'Summarize the About us page.',
      $allowed['result']['messages'][0]['content']['text'] ?? NULL,
    );
  }

  /**
   * Creates and saves an enabled prompt config without arguments.
   */
  private function createAboutUsPrompt(): McpPromptConfig {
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
    return $prompt;
  }

  /**
   * Returns the prompt names a fresh session lists.
   *
   * @return list<string>
   *   The names from prompts/list.
   */
  private function listPromptNames(): array {
    $body = $this->callMcp('prompts/list', [], $this->initializeSession());
    $this->assertArrayHasKey('result', $body);
    return array_column($body['result']['prompts'], 'name');
  }

  /**
   * Starts an MCP session as the current user.
   *
   * @return string
   *   The Mcp-Session-Id of the new session.
   */
  private function initializeSession(): string {
    $initialized = $this->doRequest($this->buildJsonRpcRequest('initialize', [
      'protocolVersion' => '2025-06-18',
      'capabilities' => [],
      'clientInfo' => ['name' => 'prompt-registration', 'version' => '1.0'],
    ]));
    $session_id = $initialized->headers->get('Mcp-Session-Id');
    $this->assertNotEmpty($session_id);
    return $session_id;
  }

  /**
   * Sends one JSON-RPC request in a session and decodes the response body.
   *
   * @param string $method
   *   The JSON-RPC method.
   * @param array<string, mixed> $params
   *   The method parameters.
   * @param string $session_id
   *   The Mcp-Session-Id header value.
   *
   * @return array<string, mixed>
   *   The decoded JSON-RPC response.
   */
  private function callMcp(string $method, array $params, string $session_id): array {
    $response = $this->doRequest($this->buildJsonRpcRequest($method, $params, $session_id));
    $this->assertSame(Response::HTTP_OK, $response->getStatusCode(), (string) $response->getContent());
    return json_decode((string) $response->getContent(), TRUE, 512, JSON_THROW_ON_ERROR);
  }

}
