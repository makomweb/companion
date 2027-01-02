# Stack Overview

## Technologies

| Component | Technology |
|-----------|-----------|
| Backend | Symfony 8 + PHP 8.5 + Caddy/FrankenPHP |
| Frontend | React 18 + Vite + TypeScript |
| AI | NeuronAI with Ollama-compatible inference, RAG, tools, and durable workflows |
| Database | MySQL 8.4 |
| Cache | Valkey (Redis compatible) |
| Testing | PHPUnit, Vitest |
| Quality | PHPStan (level 8), PHP-CS-Fixer, ESLint, Deptrac |

## Architecture

```
Browser (localhost:5173)
  ├→ Vite Dev Server (live reload)
  └→ Fetch API
     └→ http://localhost:8080/api/*
        └→ Symfony
           ├→ NeuronAI
           │  ├→ AI provider
           │  ├→ RAG/vector store
           │  └→ file-backed chat and workflow state
           ├→ MySQL
           └→ Valkey
```

## Services

**Backend** (`src/`)
- Controllers and request DTOs: HTTP endpoints (`src/Controller/API/`)
- Entities: Database models (`src/Entity/`)
- Repositories: Data queries (`src/Repository/`)
- Commands: CLI tools (`src/Command/`)
- AI: agents, adapters, RAG, observability events, and NeuronAI tools (`src/AI/`)
- Profiler: Symfony profiler integration and NeuronAI trace analysis (`src/Profiler/`)
- Security: Symfony security adapters (`src/Security/`)

**Frontend** (`frontend/src/`)
- App.tsx: Root component
- components/: Reusable UI
- pages/: Page components (optional)
- services/: API calls (optional)

## Environment Variables

**Backend** (`.env` or `.env.local`)
```
DATABASE_URL=mysql://root:secret@db:3306/companion
CACHE_URL=redis://cache:6379
APP_ENV=dev
```

**Frontend** (`frontend/.env`)
```
VITE_API_URL=http://localhost:8080
```

## Volumes (Persistent)

- `db_data`: MySQL database
- `cache_data`: Valkey cache

Both survive container restarts.

## NeuronAI

The browser chat and CLI use NeuronAI agent execution. A turn is identified by a thread ID; NeuronAI persists conversation state and suspended tool approvals across HTTP requests. The browser receives SSE events and resumes an approval by posting to the same `/api/chat` endpoint.

See [NeuronAI Tool Approvals](./features/TOOL_APPROVALS.md) for the request lifecycle.

---

**See:** [Getting Started](./GETTING_STARTED.md) | [Development Guide](./DEVELOPMENT.md) | [Commands](./COMMANDS.md)

