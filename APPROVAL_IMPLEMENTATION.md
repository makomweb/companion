# Browser-based Approval Tool Durchstich

## Übersicht

Die Approval-Funktionalität, die bisher nur in der CLI verfügbar war, ist jetzt auch im Browser-Interface integriert.

**Minimale, nicht-invasive Implementierung:**
- Backend: Approval-Requests werden im SSE-Stream neben Text-Chunks gesendet
- Frontend: Neue UI-Komponente für Approval-Requests mit Allow/Deny-Buttons
- Polling: Ein simples In-Memory-Registry koppelt Approvals zwischen Stream und HTTP-Handler

## Architektur

### Backend (`ChatResponse.php`)

1. **`StreamingApprovalHandler`**: Ersetzt die CLI-basierte `ApprovalHandler`
   - Sender Approval-Requests als SSE-Events (`type: 'approval'`)
   - Pollt `ApprovalRegistry` für Decisions (Browser sendet diese via `/api/chat/approval`)
   - Setzt Timeout auf 5 Minuten

2. **`ApprovalRegistry`**: Statisches In-Memory-Store
   - Browser POSTs Decisions → `ApprovalController` speichert diese
   - Streaming-Response pollt Registry und konsumiert gespeicherte Decisions
   - Minimal invasiv: Keine Datenbankänderungen, keine Session-Complexity

3. **SSE-Events**:
   ```json
   {
     "type": "approval",
     "request_id": "approval_1234567890abc",
     "message": "Agent requested tool approval",
     "actions": [
       {
         "id": "call_123",
         "name": "run_command",
         "description": "Execute a shell command",
         "reason": "To install dependencies"
       }
     ]
   }
   ```

### Frontend (`ChatWidget.tsx`)

1. **`ApprovalRequest` State**:
   - Speichert pending Request mit alle Aktionen
   - Tracks Decisions pro Action (approve/reject)
   - Auto-submit wenn alle entschieden

2. **UI-Komponente**:
   - Blau Box mit Approval-Message
   - Jede Action zeigt Name, Reason, Description
   - Per-Action Allow/Deny Buttons
   - Visuales Feedback (✓/✗ Icons nach Entscheidung)

3. **Stream-Handler**:
   - Erkennt `approval` Events im SSE-Stream
   - Pausiert weitere Verarbeitung
   - Input-Feld wird disabled bis Approval beantwortet

## Flow

```
User schreibt Message
  ↓
Frontend sendet POST /api/chat
  ↓
Backend streamt:
  - Text Chunks (type: 'text')
  - Wenn Approval nötig: Approval Event (type: 'approval')
  ↓
Frontend zeigt Approval UI
  ↓
User klickt Allow/Deny
  ↓
Frontend sendet POST /api/chat/approval mit Decisions
  ↓
ApprovalController speichert in ApprovalRegistry
  ↓
StreamingApprovalHandler pollt Registry
  ↓
Chat setzt sich fort...
  ↓
Backend streamt weitere Chunks
  ↓
Stream endet mit (type: 'done')
```

## Integration

### Backend-Änderungen
- `src/Controller/Api/ChatResponse.php`: Neue Approvals-Handler-Logik
- `src/Controller/Api/ApprovalController.php`: Neuer POST-Endpoint
- Alte `ChatResponse` Logik (direktes Streaming ohne Approvals) → Jetzt über Handler

### Frontend-Änderungen
- `frontend/src/features/dashboard/components/ChatWidget.tsx`: Approval-State + UI

### Tests
- `tests/Functional/Controller/Api/ApprovalControllerTest.php`: 3 Tests für Route-Existenz

## Typische Approval-Flow Beispiele

### Beispiel 1: Ein Tool mit Approval bestätigen
```
Agent: "Ich werde den Code ausführen"
  → Approval angefordert für "execute_code"
Browser zeigt: [Allow] [Deny]
User klickt: [Allow]
  → Chat setzt sich fort
Agent: "Hier sind die Ergebnisse..."
```

### Beispiel 2: Mehrere Tools mit Approvals
```
Agent: "Ich werde 3 Commands ausführen"
  → 3 Approvals: run_cmd1, run_cmd2, run_cmd3
Browser zeigt alle 3 nebeneinander
User: Approve #1 & #3, Deny #2
  → Nur #1 & #3 werden ausgeführt
Agent: "Commands 1 & 3 abgeschlossen..."
```

## Edge Cases & Robustheit

1. **Timeout**: 5 Minuten Wartezeit, dann auto-reject
2. **Multiple Requests**: Jede Approval-Request hat `uniqid()`-basierte ID
3. **Concurrent Chats**: Unterschiedliche `threadId` isolieren Streams
4. **Browser Tab Schließen**: Registry wird cleaned up
5. **Network Error**: Frontend zeigt Error bei Approval-POST

## Verbesserungsmöglichkeiten (future)

- Database-Backed Registry (statt In-Memory) für Multi-Server-Deployments
- WebSocket statt Polling für echte Bidirektionalität
- Approval-History im Backend
- Pro-Tool Approval-Policies (default allow/reject)
- Approval Automation via Rules

## Testing

Alle neuen Tests bestehen:
```bash
make test         # 41 Tests ✓
make sa            # Static Analysis ✓
make cs            # Code Style ✓
docker compose exec frontend npm run build  # Build ✓
```

## Deployment-Hinweise

- Keine Migrations erforderlich
- Keine neuen Dependencies
- Vollständig kompatibel mit bestehender CLI
- Session-basierte Authentifizierung erforderlich
