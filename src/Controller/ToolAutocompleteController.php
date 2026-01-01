<?php

declare(strict_types=1);

namespace Drupal\mcp_server\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\mcp_server\Plugin\ToolPluginManager;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Provides autocomplete suggestions for Tool plugins.
 */
final class ToolAutocompleteController extends ControllerBase {

  /**
   * Constructs a ToolAutocompleteController.
   */
  public function __construct(
    private readonly ToolPluginManager $toolPluginManager,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static(
      $container->get('plugin.manager.mcp_server.tool')
    );
  }

  /**
   * Handles autocomplete requests for tool IDs.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request object containing the search query.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   JSON response with matching tool suggestions.
   */
  public function handleAutocomplete(Request $request): JsonResponse {
    $matches = [];
    $query = $request->query->get('q');

    if (!$query) {
      return new JsonResponse($matches);
    }

    $query = strtolower($query);
    $allTools = $this->toolPluginManager->getAllTools();

    foreach ($allTools as $fullToolId => $toolDef) {
      // Match against tool ID or name/description.
      $name = $toolDef['name'] ?? $fullToolId;
      $description = $toolDef['description'] ?? '';
      $searchableText = strtolower($fullToolId . ' ' . $name . ' ' . $description);

      if (str_contains($searchableText, $query)) {
        $matches[] = [
          'value' => $fullToolId,
          'label' => sprintf('%s (%s)', $name, $fullToolId),
        ];

        // Limit results to prevent overwhelming the UI.
        if (count($matches) >= 10) {
          break;
        }
      }
    }

    return new JsonResponse($matches);
  }

}
