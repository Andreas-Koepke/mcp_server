<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Unit\Capability\Handler;

use Drupal\mcp_server\Capability\Handler\PromptConfigHandler;
use Drupal\Tests\UnitTestCase;
use Mcp\Capability\Formatter\PromptResultFormatter;
use Mcp\Schema\Content\TextContent;
use Mcp\Server\ClientGateway;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests PromptConfigHandler renders config prompts into SDK content blocks.
 *
 * Covers {{ token }} argument substitution against client-supplied values.
 *
 * @group mcp_server
 */
#[Group('mcp_server')]
final class PromptConfigHandlerTest extends UnitTestCase {

  /**
   * Text content is returned as a typed content block.
   */
  public function testTextContentFormatsToTypedBlock(): void {
    $handler = new PromptConfigHandler([
      [
        'role' => 'user',
        'content' => ['type' => 'text', 'text' => 'Analyze {{skill_level}}'],
      ],
    ]);

    $formatted = (new PromptResultFormatter())
      ->format($handler->get([], $this->createMock(ClientGateway::class)));

    $content = $formatted[0]->content;
    $this->assertInstanceOf(TextContent::class, $content);
    $this->assertSame('Analyze {{skill_level}}', $content->text);
  }

  /**
   * Supplied arguments replace their {{ token }} placeholders.
   */
  public function testArgumentsAreSubstituted(): void {
    $handler = new PromptConfigHandler([
      [
        'role' => 'user',
        'content' => [
          'type' => 'text',
          'text' => '{{skill_level}} on {{ surface }}',
        ],
      ],
    ]);

    $messages = $handler->get(
      ['skill_level' => 'advanced', 'surface' => 'clay'],
      $this->createMock(ClientGateway::class)
    );

    $this->assertSame('advanced on clay', $messages[0]['content']['text']);
  }

  /**
   * A token with no supplied value is left intact rather than blanked.
   */
  public function testUnknownTokenIsLeftLiteral(): void {
    $handler = new PromptConfigHandler([
      [
        'role' => 'user',
        'content' => ['type' => 'text', 'text' => 'Hi {{ name }}, {{ missing }}?'],
      ],
    ]);

    $messages = $handler->get(
      ['name' => 'Dan'],
      $this->createMock(ClientGateway::class)
    );
    $text = $messages[0]['content']['text'];

    $this->assertSame('Hi Dan, {{ missing }}?', $text);
  }

  /**
   * Placeholders inside nested resource content are substituted too.
   */
  public function testArgumentsSubstitutedInResourceContent(): void {
    $handler = new PromptConfigHandler([
      [
        'role' => 'user',
        'content' => [
          'type' => 'resource',
          'resource' => [
            'uri' => 'https://example.com/{{ topic }}',
            'mimeType' => 'text/plain',
            'text' => 'About {{ topic }}',
          ],
        ],
      ],
    ]);

    $messages = $handler->get(
      ['topic' => 'strategy'],
      $this->createMock(ClientGateway::class)
    );
    $resource = $messages[0]['content']['resource'];

    $this->assertSame('About strategy', $resource['text']);
    $this->assertSame('https://example.com/strategy', $resource['uri']);
  }

  /**
   * Substituted text still formats to a single typed content block.
   */
  public function testSubstitutedTextFormatsToTextContent(): void {
    $handler = new PromptConfigHandler([
      [
        'role' => 'user',
        'content' => ['type' => 'text', 'text' => 'Hello {{ who }}'],
      ],
    ]);

    $messages = $handler->get(
      ['who' => 'world'],
      $this->createMock(ClientGateway::class)
    );
    $formatted = (new PromptResultFormatter())->format($messages);

    $this->assertInstanceOf(TextContent::class, $formatted[0]->content);
    $this->assertSame('Hello world', $formatted[0]->content->text);
  }

}
