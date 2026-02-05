# Price Comparison - Laravel + Next.js (Containerized)

A containerized full-stack application with Laravel backend API and Next.js frontend.

## Project Structure

```
price-comparison/
├── backend/              # Laravel API with Sanctum auth
├── frontend/             # Next.js Application
├── docker-compose.yml    # Docker orchestration
└── README.md
```

## Development Commands

### Backend (Laravel)

```bash
# Run PHPStan static analysis
cd backend && composer analyse

# Format code with Laravel Pint
cd backend && composer format

# Run tests
cd backend && composer test

# Inside Docker container
docker-compose exec backend composer analyse
docker-compose exec backend php artisan migrate
```

### Code Quality

This project uses **Larastan (PHPStan)** for static analysis to ensure:

- ✅ Type safety across the codebase
- ✅ Early detection of bugs and potential issues
- ✅ Better IDE autocomplete and refactoring
- ✅ Enforced return types and parameter types

**Pre-commit hook** automatically runs PHPStan before each commit to maintain code quality.

### Recommended VS Code Extensions

- `calsmurf2904.vscode-larastan` - Larastan integration
- `open-southeners.laravel-pint` - Laravel Pint formatter
- `bmewburn.vscode-intelephense-client` - PHP intellisense

## Tech Stack

- **Backend**: Laravel 12, PHP 8.2+, Larastan, Laravel Sanctum
- **Frontend**: Next.js 16, React 19, TypeScript, Tailwind CSS, Axios
- **Database**: MySQL 8.0
- **Server**: FrankenPHP + Laravel Octane
- **Containerization**: Docker, Docker Compose
