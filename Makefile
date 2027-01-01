# Default target
.DEFAULT_GOAL := help

.PHONY: help
help: ## Show this help
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-20s\033[0m %s\n", $$1, $$2}'

.PHONY: env-up
env-up: ## Start the development environment (Postgres, Redis, Mailpit, RustFS)
	@docker compose --file docker-compose.yml up --detach

.PHONY: env-down
env-down: ## Stop the development environment and remove images and volumes
	@docker compose --file docker-compose.yml down --rmi all --volumes

.PHONY: rustfs-bucket
rustfs-bucket: ## Create the RustFS bucket
	@docker compose --file docker-compose.yml run --rm vevey-rustfs-bucket

.PHONY: migrate-fresh
migrate-fresh: ## Run migrations and seed the database
	@echo "Running migrations and seeding the database..."
	@php artisan migrate:fresh --seed
	@echo "Migrations and seeding completed."

.PHONY: pint
pint: ## Run Pint code style fixer
	@export XDEBUG_MODE=off
	@$(CURDIR)/vendor/bin/pint
	@unset XDEBUG_MODE

.PHONY: phpstan
phpstan: ## Run PHPStan
	@$(CURDIR)/vendor/bin/phpstan analyse --ansi

.PHONY: rector
rector: ## Run Rector
	@$(CURDIR)/vendor/bin/rector process

.PHONY: test-pint
test-pint: ## Run Pint code style fixer in test mode
	$(CURDIR)/vendor/bin/pint --test

.PHONY: test-phpstan
test-phpstan: ## Run PHPStan in test mode
	$(CURDIR)/vendor/bin/phpstan analyse --ansi

.PHONY: test-pest
test-pest: ## Run Pest tests
	@$(CURDIR)/vendor/bin/pest

.PHONY: test
test: ## Run Pest tests without browser tests
	@$(CURDIR)/vendor/bin/pest --exclude-group=browser --parallel

.PHONY: test-rector
test-rector: ## Run Rector in test mode
	$(CURDIR)/vendor/bin/rector process --dry-run

.PHONY: test-front
test-front: ## Check the format, the build and the types of the front-end
	@npm run format:check
	@npm run build
	@npm run typecheck

.PHONY: refacto
refacto: rector pint ## Run Rector then Pint

.PHONY: check
check: test-rector test-pint test-phpstan test-front test-pest ## Run Rector, Pint, PHPStan, the front-end checks and Pest
