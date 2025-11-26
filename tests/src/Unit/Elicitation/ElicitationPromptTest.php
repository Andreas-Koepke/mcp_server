<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Unit\Elicitation;

use Drupal\mcp_server\Elicitation\ElicitationPrompt;
use Drupal\Tests\UnitTestCase;

/**
 * Tests ElicitationPrompt value object validation logic.
 *
 * @group mcp_server
 * @coversDefaultClass \Drupal\mcp_server\Elicitation\ElicitationPrompt
 */
final class ElicitationPromptTest extends UnitTestCase {

  /**
   * Tests that invalid prompt type is rejected.
   *
   * @covers ::__construct
   */
  public function testRejectsInvalidPromptType(): void {
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('Invalid prompt type: invalid-type');

    new ElicitationPrompt('invalid-type', 'Question?');
  }

  /**
   * Tests that select prompt requires options.
   *
   * @covers ::__construct
   */
  public function testSelectPromptRequiresOptions(): void {
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('Options required for select prompt');

    ElicitationPrompt::select('Choose one:', []);
  }

  /**
   * Tests that multi-select prompt requires options.
   *
   * @covers ::__construct
   */
  public function testMultiSelectPromptRequiresOptions(): void {
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('Options required for multi-select prompt');

    ElicitationPrompt::multiSelect('Choose many:', []);
  }

  /**
   * Tests text prompt creation and serialization.
   *
   * @covers ::text
   * @covers ::toArray
   */
  public function testTextPromptSerializationFormat(): void {
    $prompt = ElicitationPrompt::text(
      'What is your name?',
      'default-value',
      'placeholder-text'
    );

    $array = $prompt->toArray();

    $this->assertEquals('text', $array['type']);
    $this->assertEquals('What is your name?', $array['question']);
    $this->assertEquals('default-value', $array['defaultValue']);
    $this->assertEquals('placeholder-text', $array['placeholder']);
    $this->assertArrayNotHasKey('options', $array);
  }

  /**
   * Tests that null values are filtered from serialization.
   *
   * @covers ::toArray
   */
  public function testNullValuesFilteredFromSerialization(): void {
    $prompt = ElicitationPrompt::text('Name?');

    $array = $prompt->toArray();

    $this->assertArrayHasKey('type', $array);
    $this->assertArrayHasKey('question', $array);
    $this->assertArrayNotHasKey('defaultValue', $array);
    $this->assertArrayNotHasKey('placeholder', $array);
    $this->assertArrayNotHasKey('options', $array);
  }

  /**
   * Tests select prompt with options.
   *
   * @covers ::select
   * @covers ::toArray
   */
  public function testSelectPromptWithOptions(): void {
    $options = [
      ['id' => 'option1', 'label' => 'Option 1'],
      ['id' => 'option2', 'label' => 'Option 2'],
    ];

    $prompt = ElicitationPrompt::select(
      'Choose format:',
      $options,
      'option1'
    );

    $array = $prompt->toArray();

    $this->assertEquals('select', $array['type']);
    $this->assertEquals('Choose format:', $array['question']);
    $this->assertEquals($options, $array['options']);
    $this->assertEquals('option1', $array['defaultValue']);
  }

  /**
   * Tests multi-select prompt with options.
   *
   * @covers ::multiSelect
   * @covers ::toArray
   */
  public function testMultiSelectPromptWithOptions(): void {
    $options = [
      ['id' => 'opt1', 'label' => 'First'],
      ['id' => 'opt2', 'label' => 'Second'],
    ];

    $prompt = ElicitationPrompt::multiSelect(
      'Choose features:',
      $options,
      ['opt1', 'opt2']
    );

    $array = $prompt->toArray();

    $this->assertEquals('multi-select', $array['type']);
    $this->assertEquals('Choose features:', $array['question']);
    $this->assertEquals($options, $array['options']);
    $this->assertStringContainsString('opt1', $array['defaultValue']);
    $this->assertStringContainsString('opt2', $array['defaultValue']);
  }

}
