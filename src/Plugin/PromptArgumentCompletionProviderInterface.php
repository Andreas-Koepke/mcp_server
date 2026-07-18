<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Plugin;

use Drupal\Component\Plugin\ConfigurableInterface;
use Drupal\Component\Plugin\PluginInspectionInterface;
use Drupal\Core\Plugin\PluginFormInterface;

/**
 * Interface for Prompt Argument Completion Provider plugins.
 */
interface PromptArgumentCompletionProviderInterface extends PluginInspectionInterface, ConfigurableInterface, PluginFormInterface, CompletionProviderInterface {

}
