<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Component\Plugin\ConfigurableInterface;
use Drupal\Component\Plugin\PluginInspectionInterface;
use Drupal\Core\Plugin\PluginFormInterface;

/**
 * Interface for Resource Argument Completion Provider plugins.
 *
 * Provides completion suggestions for a named variable in a resource template's
 * URI. Mirrors the prompt argument completion provider contract: it is
 * configurable and form-backed so plugin authors can expose settings, and it
 * shares the single getCompletions() invocation method with prompt providers
 * through CompletionProviderInterface.
 */
interface ResourceArgumentCompletionProviderInterface extends PluginInspectionInterface, ConfigurableInterface, PluginFormInterface, CompletionProviderInterface {

}
