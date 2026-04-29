# Client Sampling

How tools can ask the AI client to generate text.

Tools that need sampling implement `ClientGatewayAwareInterface` and use
`McpToolSamplingTrait` (`src/Traits/McpToolSamplingTrait.php`).

```php
final class MyTool extends ToolPluginBase implements ClientGatewayAwareInterface {
  use McpToolSamplingTrait;

  public function executeTool(?ToolRegistration $registration, string $toolId, array $arguments, ?ClientGateway $gateway = NULL): array {
    if ($gateway) {
      $this->setClientGateway($gateway);
    }
    $result = $this->sample('Summarize this: ...', max_tokens: 500);
    // ...
  }
}
```

`sample()` accepts a message (string, array, or `Content`), `max_tokens`, `timeout`, and
`options`. Returns `CreateSamplingMessageResult`.

The SDK's `ReferenceHandler` passes a `ClientGateway` into `execute()` on
every tool invocation, so sampling-aware tools receive it automatically.
