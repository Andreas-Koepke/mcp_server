<?php

declare(strict_types=1);

namespace Drupal\mcp_server_tool_name_test\EventSubscriber;

use Drupal\mcp_server\Event\ToolBuildEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Renames the tools a test lists in the static map.
 *
 * A static map lets one process exercise several renames.
 */
final class TestToolNameSubscriber implements EventSubscriberInterface {

  /**
   * New names keyed by plugin ID.
   *
   * @var array<string, string>
   */
  public static array $names = [];

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [ToolBuildEvent::class => 'onToolBuild'];
  }

  /**
   * Sets the new name of a listed tool.
   */
  public function onToolBuild(ToolBuildEvent $event): void {
    if (isset(self::$names[$event->definition->id()])) {
      $event->setPublicName(self::$names[$event->definition->id()]);
    }
  }

}
