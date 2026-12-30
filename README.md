<div align="center">

# Companion

<!-- Badges -->
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)
[![PHP Version](https://img.shields.io/badge/PHP-8.5-777BB4.svg?logo=php&logoColor=white)](https://www.php.net/)
[![PHPStan](https://img.shields.io/badge/PHPStan-Level%208%2F8-blueviolet)](https://phpstan.org/)
[![Docker](https://img.shields.io/badge/Docker-Multi--stage-2496ED?logo=docker&logoColor=white)](https://www.docker.com/)
![app-ci-workflow](https://github.com/makomweb/companion/actions/workflows/app-ci.yaml/badge.svg)
[![codecov](https://codecov.io/gh/makomweb/companion/graph/badge.svg?token=QA4U2DBXM9)](https://codecov.io/gh/makomweb/companion)

A full-stack application scaffold combining a **Symfony 8** backend, **React 18** frontend, and **Docker** development environment with strict, automated quality checks.

It includes [**NeuronAI**](https://docs.neuron-ai.dev/) for persistent AI conversations, RAG over indexed sources, and tool calling with browser approval flows. NeuronAI is one integrated capability rather than a separate subsystem, so the CLI and web chat share the same agent behavior.

<img src="./img/screenshot.png" alt="Companion Screenshot" width="600" />

</div>

## Requirements

- **Docker** & **Docker Compose** – for containerized services
- **Ollama** – runs locally on your machine (not containerized) for AI model inference
  - [Install Ollama](https://ollama.com)
  - Pull required models after installation:
    ```bash
    ollama pull gemma4:latest          # LLM for chat & RAG
    ollama pull mxbai-embed-large:latest  # Embedding model for RAG
    ```
  - Runs on `http://localhost:11434` by default
- **Node.js 20+** & **Composer** – optional; images handle dependency management

## Quick Start

```bash
make boot    # First-time setup (starts Docker stack + initializes DB)
make up      # Start the stack
make down    # Stop services
```

**URLs:**
- Frontend: http://localhost:5173
- Backend: http://localhost:8080/api/health
- Dashboard: http://localhost:8001
- Adminer: http://localhost:8085 (`root` / `secret`)

## Highlights

- Symfony 8 with strict types and typed API boundaries
- React, TypeScript, Vite, and SSE-based chat streaming
- NeuronAI agents with RAG, tool execution, durable workflow state, and browser approvals
- MySQL and Valkey-backed local services
- PHPStan level 8, PHPUnit, Vitest, ESLint, PHP-CS-Fixer, and Deptrac

## Common Commands

```bash
make shell            # Access backend container
make test             # Run tests
make qa               # Run the full quality suite
make help             # Show all commands
```

## Documentation

- [Getting started](./docs/GETTING_STARTED.md)
- [Stack and architecture](./docs/STACK.md)
- [Development guide](./docs/DEVELOPMENT.md)
- [Commands reference](./docs/COMMANDS.md)
- [NeuronAI tool approvals](./docs/features/TOOL_APPROVALS.md)

Start at the [documentation index](./docs/INDEX.md) for the complete map.
