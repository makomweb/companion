# Testing Browser Tool Approvals

## Automated coverage

- `ChatResponseTest` starts an agent, persists an interrupted approval run, creates a new agent instance, resumes the run through `submitApprovalDecisions()`, and verifies the streamed tool result.
- `ChatWidget.test.tsx` verifies SSE parsing when JSON events are split across network chunks.
- `ChatControllerTest` verifies that the unified chat route remains protected by authentication.

## Manual test

1. Start the application with `make up`.
2. Open the dashboard and ask `What time is it?`.
3. Confirm the browser receives an approval event and shows the `current_time` action.
4. Approve the action.
5. Verify the approval payload on the same POST route returns `text/event-stream` with the current time followed by `done`.
6. Verify a repeated or stale approval receives `409 Conflict`.

Run the complete suite with `make qa`.
