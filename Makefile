# Executables
EXEC_PHP  = php
DDEV_EXEC = ddev exec
COMPOSER  = composer

# Alias
SYMFONY = $(EXEC_PHP) bin/console

# Executables: vendors
RECTOR = vendor/bin/rector

# Misc
.DEFAULT_GOAL = help

## —— Harder, Better, Faster, Stronger  ———————————————————————————————————
help: ## Outputs this help screen
	@grep -E '(^[a-zA-Z0-9_-]+:.*?##.*$$)|(^##)' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}{printf "\033[32m%-30s\033[0m %s\n", $$1, $$2}' | sed -e 's/\[32m##/[33m/'

composer-install: composer.lock ## Install vendors according to the current composer.lock file
	ddev $(COMPOSER) install --no-progress --prefer-dist --optimize-autoloader

composer-update: ## Update dependency for php, then bump composer.json constraints
	ddev $(COMPOSER) update
	ddev $(COMPOSER) bump

composer-update-patch: ## Update dependency for php with patch versions only, then bump composer.json constraints
	ddev $(COMPOSER) update --patch-only
	ddev $(COMPOSER) bump

composer-outdated: ## List outdated direct dependencies (! minor or patch, ~ major)
	ddev $(COMPOSER) outdated --direct

composer-outdated-minor: ## List direct dependencies that composer-update will upgrade
	ddev $(COMPOSER) outdated --direct --minor-only

composer-outdated-patch: ## List direct dependencies with a patch update only
	ddev $(COMPOSER) outdated --direct --patch-only

composer-outdated-major: ## List direct dependencies with a new major version (constraint to change by hand)
	ddev $(COMPOSER) outdated --direct --major-only

composer-outdated-strict: ## Fail if a direct dependency is outdated
	ddev $(COMPOSER) outdated --direct --strict

## —— Symfony ———————————————————————————————————————————————————————————————
sf: ## List all Symfony commands
	ddev $(SYMFONY)

cc: ## Clear the cache. DID YOU CLEAR YOUR CACHE????
	ddev $(SYMFONY) c:c

warmup: ## Warmup the cache
	ddev $(SYMFONY) cache:warmup

purge: ## Purge the cache
	rm -rf var/cache/*

## —— Project ———————————————————————————————————————————————————————————————
# backup/ is also a directory: without .PHONY, make would consider this target up to date
.PHONY: backup
backup: ## Save the database now in backup/ (latest state + history)
	ddev $(SYMFONY) app:backup

reset: ## Reset data project from backup/gta5_online.sql (FILE=backup/history/… to restore an older backup)
	ddev $(SYMFONY) doctrine:database:drop --force --if-exists
	ddev $(SYMFONY) doctrine:database:create --if-not-exists
	ddev import-db --file=$(or $(FILE),backup/gta5_online.sql)
	$(MAKE) purge

## —— Tests —————————————————————————————————————————————————————————————————
test: ## Run the PHPUnit suite (FILTER=… to run some tests only)
	$(DDEV_EXEC) "php bin/phpunit $(if $(FILTER),--filter '$(FILTER)')"

test-js: ## Run the browser tests (Panther, about 4 min; FILTER=… to run some tests only)
	$(DDEV_EXEC) "php bin/phpunit --group js $(if $(FILTER),--filter '$(FILTER)')"

## —— PHPStan ———————————————————————————————————————————————————————————————
phpstan: ## Static analysis of src and tests (level in phpstan.dist.neon)
	$(DDEV_EXEC) php bin/console cache:warmup --env=dev --quiet
	$(DDEV_EXEC) vendor/bin/phpstan analyse --memory-limit=1G

## —— Rector ————————————————————————————————————————————————————————————————
rector-list: ## Show the changes Rector would make (dry run)
	$(DDEV_EXEC) $(RECTOR) process --dry-run

rector: ## Apply the Rector changes
	$(DDEV_EXEC) $(RECTOR) process

## —— PHP CS Fixer ——————————————————————————————————————————————————————————
cs-list: ## Show the coding standard fixes (dry run)
	$(DDEV_EXEC) vendor/bin/php-cs-fixer fix --dry-run --diff

cs: ## Apply the coding standard fixes
	$(DDEV_EXEC) vendor/bin/php-cs-fixer fix
