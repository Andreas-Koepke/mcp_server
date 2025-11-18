# Manual Browser Testing Guide for Label and Machine Name Fields

This document outlines the manual testing procedures for verifying the label and machine name field functionality in MCP Prompt Configuration forms.

## Prerequisites

1. Clear cache after code changes:

   ```bash
   vendor/bin/drush cache:rebuild
   ```

2. Ensure you have a user account with the "administer mcp prompt configurations" permission.

## Test Scenarios

### Scenario 1: Create New Prompt with Arguments

**Objective**: Verify label and machine name fields work correctly when creating a new prompt.

**Steps**:

1. Navigate to `/admin/config/services/mcp-server/prompts`
2. Click "Add MCP Prompt Configuration"
3. Fill in basic prompt information:
   - ID: `test_prompt_manual`
   - Label: `Test Prompt Manual`
   - Title: `Manual Testing Prompt`
   - Description: `Used for manual testing of label and machine name fields`
4. Add a new argument by clicking "Add argument"
5. In the Label field, type: "Search Query"
6. Observe that the Machine Name field auto-populates with: "search_query"
7. Fill in Description: "The user's search query"
8. Check "Required"
9. Add a second argument with:
   - Label: "Max Results"
   - Machine Name: Should auto-generate "max_results"
   - Description: "Maximum number of results to return"
   - Required: Unchecked
10. Save the form

**Expected Results**:

- Label field is required and cannot be empty
- Machine name auto-generates from label with proper formatting (lowercase, underscores)
- Both fields save correctly
- Form submission succeeds with success message

**Edge Cases to Test**:

- Special characters in label (e.g., "User's Query") should become "users_query"
- Numbers in label (e.g., "Top 10") should become "top_10"
- Multiple spaces should collapse (e.g., "Max Results" becomes "max_results")

### Scenario 2: Edit Existing Prompt

**Objective**: Verify that existing prompts load correctly with both label and machine name fields.

**Steps**:

1. Navigate to `/admin/config/services/mcp-server/prompts`
2. Click "Edit" on the prompt created in Scenario 1
3. Verify both arguments display with:
   - Label: "Search Query"
   - Machine Name: "search_query" (read-only or editable but preserves value)
   - Description and Required checkbox values preserved
4. Edit the label of the first argument to: "User Search Query"
5. Verify machine name remains "search_query" (doesn't auto-update)
6. Save the form

**Expected Results**:

- All field values load correctly from storage
- Machine name field does NOT auto-update when editing label (preserves existing value)
- Changes save successfully
- Updated label displays in form after reload

### Scenario 3: Machine Name Override

**Objective**: Verify users can manually override the auto-generated machine name.

**Steps**:

1. Create a new prompt or edit existing one
2. Add a new argument
3. Type Label: "Test Argument"
4. Before moving to another field, manually change Machine Name to: "custom_name"
5. Fill in other required fields
6. Save the form
7. Edit the prompt again

**Expected Results**:

- Manual machine name override is accepted
- Custom machine name persists after save
- No validation errors for valid machine name format

### Scenario 4: Validation Testing

**Objective**: Test field validation rules.

**Steps**:

1. Try to save an argument with:
   - Empty Label field
   - **Expected**: Validation error preventing save
2. Try to save an argument with:
   - Label: "Test"
   - Machine Name: "" (manually cleared)
   - **Expected**: Validation error preventing save
3. Try to create two arguments with the same machine name:
   - Argument 1: Label="First", Machine Name="duplicate"
   - Argument 2: Label="Second", Machine Name="duplicate"
   - **Expected**: Validation error about duplicate machine names
4. Try to save an argument with invalid machine name characters:
   - Machine Name: "invalid-name!" (with hyphen and exclamation)
   - **Expected**: Validation error or auto-correction

**Expected Results**:

- All validation rules enforce correctly
- Clear error messages guide users to fix issues
- Form prevents save until all validation passes

### Scenario 5: AJAX Functionality

**Objective**: Verify AJAX operations work correctly with new fields.

**Steps**:

1. Create or edit a prompt
2. Add multiple arguments using "Add argument" button
3. Verify each new argument row has both Label and Machine Name fields
4. Remove an argument using "Remove" button
5. Reorder arguments if drag-and-drop is available
6. Save the form

**Expected Results**:

- AJAX add/remove operations work smoothly
- No JavaScript errors in browser console
- All field values preserve during AJAX operations
- Form submission includes all arguments correctly

### Scenario 6: MCP Protocol Output Verification

**Objective**: Confirm the MCP protocol receives correct field mappings.

**Steps**:

1. Create a prompt with arguments as in Scenario 1
2. Enable the prompt (ensure status is checked)
3. Use MCP Inspector or API client to call `prompts/list` endpoint
4. Inspect the JSON response for the test prompt

**Expected JSON Structure**:

```json
{
  "prompts": [
    {
      "name": "Test Prompt Manual",
      "title": "Manual Testing Prompt",
      "description": "Used for manual testing of label and machine name fields",
      "arguments": [
        {
          "name": "search_query",
          "title": "Search Query",
          "description": "The user's search query",
          "required": true
        },
        {
          "name": "max_results",
          "title": "Max Results",
          "description": "Maximum number of results to return",
          "required": false
        }
      ]
    }
  ]
}
```

**Expected Results**:

- `label` from storage maps to `title` in MCP protocol
- `machine_name` from storage maps to `name` in MCP protocol
- All other fields (description, required) remain correct

## Regression Testing

After completing all scenarios, verify the following still work:

1. **Prompts without arguments**: Create a prompt with no arguments and verify it saves/loads correctly
2. **Existing prompts**: Load prompts created before the label/machine_name changes (if any test data exists)
3. **Completion providers**: If arguments have completion providers, verify they still function
4. **Export/Import**: Export configuration and re-import to verify field structure is correct

## Known Limitations

- Machine name field may not be truly read-only during edit (depends on implementation)
- Auto-generation only works on initial entry, not when editing existing labels
- Special character handling in machine name generation follows Drupal conventions

## Troubleshooting

If issues occur during testing:

1. **Check browser console** for JavaScript errors
2. **Check Drupal logs**: `vendor/bin/drush watchdog:show`
3. **Clear cache**: `vendor/bin/drush cache:rebuild`
4. **Verify database schema** is up to date: `vendor/bin/drush updatedb`
5. **Check PHP error logs** for server-side validation issues

## Reporting Issues

When reporting issues found during manual testing, include:

- Scenario number and step where issue occurred
- Expected vs actual behavior
- Browser and version used
- Any JavaScript console errors
- PHP error logs if available
- Screenshots if helpful
