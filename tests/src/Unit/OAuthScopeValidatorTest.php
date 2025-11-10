<?php

declare(strict_types=1);

namespace Drupal\Tests\mcp_server\Unit;

use Drupal\mcp_server\Service\OAuthScopeValidator;
use Drupal\mcp_server\Service\ScopeValidationResult;
use Drupal\Tests\UnitTestCase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Unit tests for OAuthScopeValidator::validateScopes() logic.
 *
 * These tests focus on the core business logic of scope validation (AND logic)
 * and edge cases. Token extraction is tested in kernel tests since it requires
 * entity loading.
 *
 * @group mcp_server
 * @coversDefaultClass \Drupal\mcp_server\Service\OAuthScopeValidator
 */
final class OAuthScopeValidatorTest extends UnitTestCase {

  /**
   * Tests validation succeeds when all required scopes are present.
   *
   * @covers ::validateScopes
   */
  public function testValidationSucceedsWithAllScopesPresent(): void {
    $validator = $this->createValidator();

    $required = ['read', 'write'];
    $token = ['read', 'write', 'admin'];

    $result = $validator->validateScopes($required, $token);

    $this->assertInstanceOf(ScopeValidationResult::class, $result);
    $this->assertTrue($result->isValid);
    $this->assertEmpty($result->missingScopes);
    $this->assertEquals($required, $result->requiredScopes);
    $this->assertEquals($token, $result->tokenScopes);
  }

  /**
   * Tests validation fails when some scopes are missing.
   *
   * @covers ::validateScopes
   */
  public function testValidationFailsWithMissingScopes(): void {
    $validator = $this->createValidator();

    $required = ['read', 'write', 'delete'];
    $token = ['read', 'write'];

    $result = $validator->validateScopes($required, $token);

    $this->assertFalse($result->isValid);
    $this->assertEquals(['delete'], $result->missingScopes);
    $this->assertEquals($required, $result->requiredScopes);
    $this->assertEquals($token, $result->tokenScopes);
  }

  /**
   * Tests validation succeeds when no scopes are required.
   *
   * @covers ::validateScopes
   */
  public function testValidationSucceedsWithNoRequiredScopes(): void {
    $validator = $this->createValidator();

    $required = [];
    $token = ['read', 'write'];

    $result = $validator->validateScopes($required, $token);

    $this->assertTrue($result->isValid);
    $this->assertEmpty($result->missingScopes);
  }

  /**
   * Tests validation fails when token has no scopes but scopes are required.
   *
   * @covers ::validateScopes
   */
  public function testValidationFailsWithEmptyTokenScopes(): void {
    $validator = $this->createValidator();

    $required = ['read', 'write'];
    $token = [];

    $result = $validator->validateScopes($required, $token);

    $this->assertFalse($result->isValid);
    $this->assertEquals(['read', 'write'], $result->missingScopes);
  }

  /**
   * Tests validation is order-independent.
   *
   * @covers ::validateScopes
   */
  public function testValidationIsOrderIndependent(): void {
    $validator = $this->createValidator();

    $required = ['a', 'b', 'c'];
    $token = ['c', 'a', 'b'];

    $result = $validator->validateScopes($required, $token);

    $this->assertTrue($result->isValid);
    $this->assertEmpty($result->missingScopes);
  }

  /**
   * Tests validation handles duplicate scopes gracefully.
   *
   * @covers ::validateScopes
   */
  public function testValidationHandlesDuplicates(): void {
    $validator = $this->createValidator();

    $required = ['read', 'write'];
    $token = ['read', 'read', 'write'];

    $result = $validator->validateScopes($required, $token);

    $this->assertTrue($result->isValid);
    $this->assertEmpty($result->missingScopes);
  }

  /**
   * Tests validation is case-sensitive.
   *
   * @covers ::validateScopes
   */
  public function testValidationIsCaseSensitive(): void {
    $validator = $this->createValidator();

    $required = ['Read'];
    $token = ['read'];

    $result = $validator->validateScopes($required, $token);

    $this->assertFalse($result->isValid);
    $this->assertEquals(['Read'], $result->missingScopes);
  }

  /**
   * Creates a minimal OAuthScopeValidator for testing validateScopes().
   *
   * @return \Drupal\mcp_server\Service\OAuthScopeValidator
   *   The validator instance.
   */
  private function createValidator(): OAuthScopeValidator {
    $entityTypeManager = $this->createMock(EntityTypeManagerInterface::class);
    $requestStack = $this->createMock(RequestStack::class);

    return new OAuthScopeValidator($entityTypeManager, $requestStack);
  }

}
