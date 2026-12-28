# Companion Documentation

A Symfony 8 + React 18 application with NeuronAI-powered chat, Docker, and strict automated quality checks.

## Start here

1. [Getting started](./GETTING_STARTED.md) — prerequisites, first run, local URLs, and troubleshooting
2. [Stack overview](./STACK.md) — services, dependencies, and architecture
3. [Development guide](./DEVELOPMENT.md) — backend, frontend, NeuronAI, and testing conventions
4. [Commands reference](./COMMANDS.md) — supported Make targets

## Features

- [NeuronAI tool approvals](./features/TOOL_APPROVALS.md) — unified HTTP flow, persistence, SSE continuation, and verification

## Quick reference

```bash
make boot           # Setup everything (first time only)
make up             # Start services
make down           # Stop services
make shell          # Access backend container
make test           # Run all tests
make qa             # Full quality checks
make help           # Show all commands
```

Services:
- Frontend: http://localhost:5173
- Backend health: http://localhost:8080/api/health
- Dashboard: http://localhost:8001
- Adminer: http://localhost:8085 (`root` / `secret`)

