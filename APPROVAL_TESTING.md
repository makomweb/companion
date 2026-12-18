# Testing the Approval Tool Browser Integration

## Quick Start

### Prerequisites
```bash
make up     # Start all services
```

### Manual Browser Test

1. Open http://localhost:5173 in your browser
2. Navigate to the Chat page
3. Send a message: "What tools do you have available?"

### Expected Behavior

**Without Approvals:**
- Chat streams text chunks in real-time
- Message completes normally
- Example: "I have access to basic tools..."

**With Tool Approvals (if enabled):**
1. Chat shows streaming response
2. When agent requests tool approval:
   - Chat pauses
   - Blue "Approval Request" box appears
   - Shows tool name, reason, description
   - User sees [Allow] [Deny] buttons
3. User clicks Allow or Deny:
   - Button changes to ✓ or ✗
   - Chat continues automatically
   - Agent response completes

### Automated Tests

```bash
# Backend Tests
make test       # 41 tests (includes 3 new Approval Controller tests)

# Static Analysis  
make sa         # PHPStan level 8/8 ✓

# Code Style
make cs         # PHP-CS-Fixer checks ✓

# Frontend Build
docker compose exec frontend npm run build    # ✓

# Frontend Linting
docker compose exec frontend npm run lint     # (pre-existing HealthStatus error, not related)
```

### Test Cases

#### ApprovalControllerTest
1. `test_approval_route_exists()` - Route responds with 401 (requires auth)
2. `test_approval_requires_request_id()` - Missing request_id returns error
3. `test_approval_requires_decisions()` - Missing decisions returns error

#### Existing Tests
- All 38 original unit/functional tests still pass
- No regression in chat functionality
- ObservableChat tests verify approval flow

## Browser DevTools Inspection

### Console
- No errors should appear
- Check for fetch requests to `/api/chat` and `/api/chat/approval`

### Network Tab
1. POST /api/chat
   - Response: `text/event-stream`
   - Headers: `Cache-Control: no-cache`
   - Body: SSE events (text, approval, done)

2. POST /api/chat/approval (if approval was needed)
   - Request JSON: `{request_id, decisions}`
   - Response: `{status: "ok"}`

### Application Tab (Storage)
- Session cookies maintained between requests
- No new data stored (approval decisions are ephemeral)

## Troubleshooting

### "Full authentication is required" on /api/chat/approval
- **Cause**: Session cookie lost between requests
- **Fix**: Ensure credentials: 'include' in fetch (already done)

### Approval doesn't appear in browser
- **Cause**: Agent didn't request approval (depends on tools configured)
- **Check**: Backend logs with `make logs`

### "Approval stream timeout"
- **Cause**: 5-minute timeout waiting for decision
- **Fix**: Click Allow/Deny within 5 minutes

### UI Shows "undefined" in Approval box
- **Cause**: Missing action properties
- **Check**: Backend sends all required fields (name, id required; description/reason optional)

## Load Testing Considerations

The polling mechanism uses:
- 100ms sleep between polls (configurable in `StreamingApprovalHandler::waitForDecision()`)
- 5-minute timeout per approval
- In-memory registry (not suitable for multi-server setups)

For production multi-server deployment, consider:
1. Database-backed registry (replace `ApprovalRegistry::$decisions`)
2. Redis for distributed polling
3. WebSocket for real-time updates (not polling)
