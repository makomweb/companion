# Commands Reference

All available Make commands for local development.

## Lifecycle

| Command | Purpose |
|---------|---------|
| `make boot` | Full setup: build, install, start, init DB |
| `make build` | Build Docker images |
| `make up` | Start services |
| `make down` | Stop services |
| `make restart` | Restart app & cache |
| `make open` | Open the local application |
| `make hint` | Print local service URLs |

## Development

| Command | Purpose |
|---------|---------|
| `make shell` | Access backend container bash |
| `make logs` | View real-time logs (Ctrl+C to exit) |
| `make help` | Show all commands |
| `make composer-install` | Install PHP dependencies |
| `make composer-require PKG=vendor/package` | Add a PHP dependency |
| `make npm-install` | Install frontend dependencies |
| `make npm-require PKG=package` | Add a frontend dependency |

## Database

| Command | Purpose |
|---------|---------|
| `make db` | Create database & schema |
| `make create-database` | Create database only |
| `make create-schema` | Create tables from entities |
| `make seed` | Create demo and admin users |

## Quality Assurance

| Command | Purpose |
|---------|---------|
| `make test` | Run PHPUnit tests |
| `make frontend-test` | Run Vitest (React) tests |
| `make frontend-build` | Build the Vite frontend |
| `make sa` | Static analysis (PHPStan) |
| `make cs` | Fix code style |
| `make arch` | Architecture check (Deptrac) |
| `make qa` | Full suite (SA + CS + Tests + Arch) |

**Run `make qa` before committing.**

## Inside Container (`make shell`)

```bash
# Symfony
bin/console list                 # All Symfony commands
bin/console make:entity User     # Create entity
bin/console make:controller Ctrl # Create controller
bin/console make:test --test-class X # Create test

# Database
bin/console doctrine:migrations:migrate

# Testing
bin/phpunit                      # Run all tests
bin/phpunit tests/Unit/X.php     # Specific file

# Quality
vendor/bin/phpstan analyse --memory-limit=1G
vendor/bin/php-cs-fixer fix
```

## See Also

- **Stack:** [Stack Overview](./STACK.md)
- **Development:** [Development Guide](./DEVELOPMENT.md)
- **Getting Started:** [Getting Started](./GETTING_STARTED.md)

