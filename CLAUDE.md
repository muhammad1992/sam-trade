# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

SAM-TRADE (SAMHISOB) is a modular Laravel 12 trade and business management system with separate modules for Trade, Inventory, Cash, and Repair management. Built with performance and scalability in mind using Laravel Octane, PostgreSQL, and modern frontend stack.

## Tech Stack

- **Backend**: Laravel 12, PHP 8.4, Laravel Octane (RoadRunner)
- **Frontend**: Vue 3 + Inertia.js, PrimeVue 4, Tailwind CSS 4, Vite
- **Database**: PostgreSQL 16.4
- **Admin Panel**: Filament 4 with multi-panel architecture
- **Queue**: Database driver
- **Testing**: Pest PHP
- **Docker**: Full containerization with Docker Compose

## Module Architecture

Application uses `nwidart/laravel-modules` with this standard structure:

```
Modules/[ModuleName]/
├── app/
│   ├── Actions/           # Laravel Actions (lorisleiva/laravel-actions)
│   ├── Events/           # Event classes
│   ├── Listeners/        # Event listeners
│   ├── Models/           # Eloquent models with observers
│   ├── Observers/        # Model observers (via PHP 8 attributes)
│   ├── Services/         # Business logic services
│   └── Filament/         # Admin panel resources
├── database/
│   ├── migrations/       # Module migrations
│   └── seeders/         # Module seeders
└── resources/
    └── js/              # Vue components (Mingle integration)
```

### Active Modules
- **Trade**: Orders, customers, payments, debt ledgers (FIFO allocation)
- **Inventory**: Warehouse management, stock tracking
- **Cash**: Currency rates, cashbox operations
- **Repair**: Repair service tracking

## Key Architectural Patterns

### 1. Observer-Driven Architecture
Models use PHP 8 attributes for observer registration:
```php
#[ObservedBy([OrderObserver::class])]
class Order extends Model { }
```
Check observers before adding new event listeners - most lifecycle events are already handled.

### 2. Action Classes Pattern
Business logic encapsulated in Action classes that can serve as:
- Console commands
- Controllers
- Jobs
- Event listeners

Location: `/Modules/[Module]/app/Actions/`

### 3. Service Layer
Complex business operations in service classes:
- `OrderCalculationService` - Order totals and payments
- `DebtLedgerService` - Customer debt tracking
- `CurrencyRateService` - Currency conversions
- `AllocateCustomerPaymentsFifo` - FIFO payment allocation

### 4. Filament Resource Organization
Resources use separated concerns pattern:
```
Resources/OrderResource.php
Resources/OrderResource/
├── Pages/           # CRUD pages
├── Schemas/         # Reusable form schemas
├── Tables/          # Table configurations
└── RelationManagers/
```

### 5. Event-Driven Updates
Order/Payment lifecycle managed through events:
- `OrderCreated`, `OrderUpdated`, `OrderDeleted`
- `PaymentCreated`, `PaymentUpdated`, `PaymentDeleted`
- Listeners handle calculations, allocations, and ledger updates

## Essential Development Commands

### Quick Start
```bash
# Start Docker environment
make start

# Development server with queue, logs, and vite
composer dev

# Quick development setup
make good-dev
```

### Docker Operations
```bash
make ssh              # Enter PHP container
make ssh-su           # Enter as root
make node            # Enter Node container
make restart         # Restart all services
```

### Database
```bash
make migrate         # Run migrations
make migrate-fresh   # Fresh migration (wipes data)
make seed-force      # Seed database
make reset-db        # Complete reset
make trade           # Reset Trade module specifically
```

### Module Generators
```bash
# Create migration
php artisan module:make:migration CreateTableName Trade

# Create model
php artisan module:make:model ModelName Trade

# Create Filament resource
php artisan module:make:filament-resource ResourceName --panel=trade Trade

# Create action
php artisan module:make:action ActionName Trade

# Create service
php artisan module:make:service ServiceName Trade
```

### Cache & Optimization
```bash
make clear           # Clear all caches (development)
make cache          # Optimize for production
```

### Permissions (Filament Shield)
```bash
make shield-generate-all    # Regenerate all permissions
php artisan shield:generate --all --panel=trade
```

### Frontend
```bash
make node-install    # Install npm packages
make node-build     # Build assets
npm run dev         # Start Vite dev server
```

### Testing
```bash
php artisan test                    # Run all tests
php artisan test --filter="name"   # Run specific test
php artisan test Modules/Trade     # Test specific module
```

### Deployment
```bash
make deploy         # Production deployment
make deploy-dev     # Development deployment with seeding
```

## Docker Network

Services use custom bridge network (172.147.0.0/24):
- **App** (PHP-FPM): 172.147.0.2
- **Nginx**: 172.147.0.3 (port 8001)
- **PostgreSQL**: 172.147.0.4 (port 5447)
- **pgAdmin**: 172.147.0.5 (port 8347)
- **Node**: 172.147.0.7 (port 3047)
- **Redis**: 172.147.0.9 (port 6347)

## Database Patterns

### Migrations
Located in `/Modules/[Module]/database/migrations/`

### Key Tables
- `orders` - Soft deletes, status enum, currency support
- `order_items` - Product lines with pricing
- `order_payments` - Payment tracking with currency
- `debt_ledgers` - Double-entry bookkeeping (debit/credit)
- `customers` - Soft deletes, region/province relations

### Model Features
- Soft deletes on most models
- PHP 8 backed enums for statuses
- Observers via attributes
- Computed attributes using `Attribute` class
- Factories for testing

## Frontend Architecture

### Vue 3 + Inertia + Mingle
- Vue components in `/Modules/[Module]/resources/js/`
- Mingle bridges Livewire with Vue components
- PrimeVue 4 components auto-imported
- Tailwind CSS 4 for styling

### Component Pattern
```javascript
// Mingle component receives wire object
const props = defineProps({
    wire: Object,
    mingleData: Object
})

// Call Livewire methods from Vue
await props.wire.methodName(params)
```

## Business Logic Patterns

### FIFO Payment Allocation
- Payments allocated to oldest orders first
- Respects currency boundaries
- Handles overpayments and changes
- Triggered by observers on order/payment events

### Debt Ledger System
- Double-entry bookkeeping
- `debit` entries increase debt (orders)
- `credit` entries reduce debt (payments)
- Running balance maintained
- Linked to orders and payments

### Currency Conversion
- Historical rate tracking
- Date-based conversions
- Multiple currency support (UZS, USD)
- Used in all financial calculations

## Environment Configuration

### Key Variables
```env
APP_TIMEZONE=Asia/Tashkent
APP_LOCALE=ru

DB_CONNECTION=pgsql
DB_PORT=5432

QUEUE_CONNECTION=database
CACHE_STORE=database
SESSION_DRIVER=file

OCTANE_SERVER=roadrunner
PHP_OPCACHE_ENABLE=1
```

## Important Notes

1. **Always use module structure** - Never create files outside modules unless core functionality
2. **Observers over events** - Check existing observers before adding listeners
3. **PostgreSQL specific** - Uses `pgsql` connection, not MySQL
4. **Docker first** - Run commands inside containers or via Makefile
5. **Action classes** - Encapsulate business logic in Action classes
6. **Filament resources** - Use separated schemas pattern
7. **Test with Pest** - Use Pest syntax, not PHPUnit
8. **Permission regeneration** - Run after adding new resources
9. **FIFO allocation** - Customer payments follow FIFO principle
10. **Currency boundaries** - No cross-currency payment allocation

## Debugging & Logs

```bash
# View logs in real-time
php artisan pail

# Clear logs
make clear-logs

# View queue failures
php artisan queue:failed
```

## Git Workflow

- Main branch: `main`
- Current branch visible in git status
- Use descriptive commit messages
- Run tests before committing

## Common Troubleshooting

### Queue Issues
```bash
# Restart queue worker
php artisan queue:restart

# Clear failed jobs
php artisan queue:flush
```

### Cache Problems
```bash
# Clear everything
make clear

# Rebuild cache
make cache
```

### Permission Errors
```bash
# Regenerate all permissions
make permissions

# Fix file permissions
make fix-permissions
```