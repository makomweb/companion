# Browser Tool Approvals

## HTTP flow

`POST /api/chat` starts a NeuronAI run for a user-scoped thread. The response is an SSE stream:

- `text` events contain model output.
- `approval` events contain NeuronAI's persisted run ID, interrupt ID and pending actions.
- A suspended run ends the HTTP request without a `done` event.
- A completed run ends with `done`.

An approval payload sent to the same `POST /api/chat` route binds a fresh agent instance to the same thread, verifies the persisted run and interrupt IDs, and calls `submitApprovalDecisions()`. Its response is the next SSE segment. If NeuronAI suspends again, the frontend receives another `approval` event and repeats the decision request.

## Persistence

`NotesRag` uses the configured NeuronAI `PersistenceInterface`, just like the CLI agent. The suspended workflow state and its conversation history therefore survive request and process boundaries. There is no approval registry, polling loop, or storage of live agent objects.

Client thread IDs are namespaced with the authenticated user's identifier before they become NeuronAI workflow IDs.

## Frontend

The browser uses one buffered SSE reader for both endpoints, preserving the same assistant message across approval continuations. The approval payload contains:

```json
{
  "thread_id": "client-thread-id",
  "request_id": "neuron-run-id",
  "interrupt_id": 1,
  "decisions": {
    "tool-call-id": "approve"
  }
}
```
