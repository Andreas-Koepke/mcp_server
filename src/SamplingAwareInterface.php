<?php

declare(strict_types=1);

namespace Drupal\mcp_server;

use Mcp\Server\ClientGateway;

/**
 * Interface for MCP tools that require sampling capabilities.
 *
 * Tools implementing this interface will receive a ClientGateway instance
 * before execution, allowing them to request LLM sampling from the client.
 *
 * Use the McpToolSamplingTrait for a convenient implementation.
 *
 * @see \Drupal\mcp_server\Traits\McpToolSamplingTrait
 */
interface SamplingAwareInterface {

  /**
   * Sets the client gateway for sampling requests.
   *
   * @param \Mcp\Server\ClientGateway $gateway
   *   The client gateway instance.
   */
  public function setClientGateway(ClientGateway $gateway): void;

}
