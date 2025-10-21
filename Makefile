.PHONY: help up down build migrate seed fresh test pint stan logs shell

help: ## Show this help message
	@echo 'Usage: make [target]'
	@echo ''
	@echo 'Available targets:'
	@awk 'BEGIN {FS = ":.*?## "} /^[a-zA-Z_-]+:.*?## / {printf "  \033[36m%-15s\033[0m %s\n", $$1, $$2}' $(MAKEFILE_LIST)

up: ## Start all containers
	docker compose up -d

down: ## Stop all containers
	docker compose down

build: ## Build all containers
	docker compose build

restart: ## Restart all containers
	docker compose restart

migrate: ## Run database migrations
	docker compose exec api php artisan migrate

migrate-fresh: ## Fresh migration (WARNING: drops all tables)
	docker compose exec api php artisan migrate:fresh

seed: ## Run database seeders
	docker compose exec api php artisan db:seed

fresh: ## Fresh migration + seed
	docker compose exec api php artisan migrate:fresh --seed

test: ## Run PHPUnit tests
	docker compose exec api php artisan test

pint: ## Run Laravel Pint (code formatter)
	docker compose exec api ./vendor/bin/pint

stan: ## Run PHPStan (static analysis)
	docker compose exec api ./vendor/bin/phpstan analyse

logs: ## Tail logs
	docker compose logs -f

logs-api: ## Tail API logs
	docker compose logs -f api

shell: ## Open bash shell in API container
	docker compose exec api sh

mysql-shell: ## Open MySQL shell
	docker compose exec mysql mysql -u upt_user -pupt_password upt_cart

redis-cli: ## Open Redis CLI
	docker compose exec redis redis-cli

mailpit: ## Open Mailpit UI
	@echo "Opening Mailpit at http://localhost:8025"
	@open http://localhost:8025 || xdg-open http://localhost:8025

install: build up migrate seed ## Full setup (build + up + migrate + seed)

clean: down ## Clean up containers and volumes
	docker compose down -v

# Frontend commands
frontend-install: ## Install frontend dependencies
	cd frontend && npm install

frontend-dev: ## Start frontend dev server
	cd frontend && npm run dev

frontend-build: ## Build frontend for production
	cd frontend && npm run build

frontend-test: ## Run frontend tests
	cd frontend && npm test

# GCP deployment commands
deploy-api-staging: ## Deploy API to Cloud Run (staging)
	gcloud builds submit --config=ops/gcp/cloudbuild.yaml --substitutions=_ENV=staging

deploy-frontend-staging: ## Deploy frontend to Firebase Hosting (staging)
	cd frontend && npm run build && firebase deploy --only hosting:staging

deploy-staging: deploy-api-staging deploy-frontend-staging ## Deploy full stack to staging
