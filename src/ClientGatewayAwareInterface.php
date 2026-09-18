<?php

declare(strict_types=1);

namespace Drupal\mcp_server;

use Mcp\Server\ClientGateway;

/**
 * Interface for MCP tools that require access to the ClientGateway.
 *
 * Tools implementing this interface receive a ClientGateway instance before
 * execution so they can talk to the MCP client, for example to report
 * progress or elicit input.
 */
interface ClientGatewayAwareInterface {

  /**
   * Sets the client gateway.
   *
   * @param \Mcp\Server\ClientGateway $gateway
   *   The client gateway instance.
   */
  public function setClientGateway(ClientGateway $gateway): void;

}
