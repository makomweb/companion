# NeuronAI Tool Approvals

Browser chat uses NeuronAI's persisted workflow interruptions. A tool approval is not held in PHP memory and does not keep the original HTTP connection open.

## Unified endpoint

`POST /api/chat` accepts one of two payloads.

Start a turn:

```json
{
  "thread_id": "client-thread-id",
  "message": "What time is it?"
}
```

Resume an approval:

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

## Response lifecycle

Both requests return SSE:

- `text` contains streamed model output.
- `approval` contains NeuronAI's run ID, interrupt ID, and pending tool actions.
- `done` marks normal completion.

When a run suspends, the first HTTP response ends after the `approval` event. The frontend submits the decision to the same endpoint. A fresh agent instance binds to the persisted thread and calls `submitApprovalDecisions()`.

If a resumed run suspends again, the frontend handles another `approval` event and repeats the same flow.

## Persistence and isolation

`NotesRag` uses the configured NeuronAI `PersistenceInterface`. The suspended workflow and chat history therefore survive HTTP request and process boundaries. Client thread IDs are namespaced with the authenticated user before becoming NeuronAI workflow IDs.

The continuation is validated against:

- the current user-scoped thread;
- the persisted run ID;
- the interrupt ID;
- a suspended `ApprovalRequest`.

Stale or already processed approvals do not resume a different run.

## Frontend

The browser uses one buffered SSE reader for both start and resume requests. It preserves the same assistant message and timestamp across approval continuations and handles events split across network chunks.

## Verification

Automated coverage includes persisted resume across separate agent instances and fragmented SSE parsing.

```bash
make test
make frontend-test
make qa
```

For a manual check, ask `What time is it?`, approve `current_time`, and verify that the continued SSE stream contains the server time followed by `done`.
