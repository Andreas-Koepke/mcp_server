---
id: 1
group: "infrastructure-removal"
dependencies: []
status: "completed"
created: 2025-11-27
skills:
  - php
  - drupal
---
# Remove Obsolete Sampling/Elicitation Infrastructure

## Objective

Delete all custom sampling, elicitation, streaming, and pending request infrastructure that becomes obsolete with the SDK migration.

## Skills Required

- PHP file management
- Drupal service configuration (services.yml)
- Drupal database schema (install file)

## Acceptance Criteria

- [ ] All Sampling classes removed: `SamplingCoordinator.php`, `SamplingInstruction.php`, `SamplingResponse.php`, `StreamingResult.php`
- [ ] All Elicitation classes removed: `ElicitationCoordinator.php`, `ElicitationPrompt.php`, `ElicitationResponse.php`
- [ ] All Streaming classes removed: `StreamingResult.php`, `StreamingResponseEmitter.php`
- [ ] All PendingRequest classes removed: `PendingRequestId.php`, `PendingRequestRepository.php`, `RequestEnvelope.php`, `ResponseEnvelope.php`
- [ ] Empty directories (`src/Sampling/`, `src/Elicitation/`, `src/Streaming/`, `src/PendingRequest/`) removed
- [ ] Related service definitions removed from `mcp_server.services.yml`
- [ ] Database schema `mcp_pending_request` removed from `mcp_server.install`
- [ ] Obsolete tests removed: `CoordinatorIntegrationTest.php`, `SamplingElicitationServiceWiringTest.php`, `SessionIsolationTest.php`, `PendingRequestRepositoryTest.php`
- [ ] No PHP syntax errors after removal
- [ ] PHPStan passes on remaining code

## Technical Requirements

Files to delete:
```
src/Sampling/SamplingCoordinator.php
src/Sampling/SamplingInstruction.php
src/Sampling/SamplingResponse.php
src/Sampling/StreamingResult.php
src/Elicitation/ElicitationCoordinator.php
src/Elicitation/ElicitationPrompt.php
src/Elicitation/ElicitationResponse.php
src/Streaming/StreamingResult.php
src/Streaming/StreamingResponseEmitter.php
src/PendingRequest/PendingRequestId.php
src/PendingRequest/PendingRequestRepository.php
src/PendingRequest/RequestEnvelope.php
src/PendingRequest/ResponseEnvelope.php
tests/src/Kernel/CoordinatorIntegrationTest.php
tests/src/Kernel/SamplingElicitationServiceWiringTest.php
tests/src/Kernel/SessionIsolationTest.php
tests/src/Kernel/PendingRequestRepositoryTest.php
```

Services to remove from `mcp_server.services.yml`:
- `mcp_server.sampling_coordinator`
- `mcp_server.elicitation_coordinator`
- `mcp_server.pending_request_repository`
- `mcp_server.streaming_response_emitter`

Database schema to remove from `mcp_server.install`:
- `mcp_pending_request` table definition in `hook_schema()`

## Input Dependencies

None - this is the first task

## Output Artifacts

- Clean codebase with only SDK-compatible code remaining
- Updated `mcp_server.services.yml` without obsolete services
- Updated `mcp_server.install` without obsolete schema

## Implementation Notes

- Delete files in order: classes first, then empty directories
- Check for any imports or usages of deleted classes before removing
- Verify no other code references the deleted services
- Run `vendor/bin/drush cache:rebuild` after changes
- Run PHPStan to verify no broken references
