.PHONY: env-gen up down

random-secret = $(shell openssl rand -hex $(1))
replace-env = -e 's|^$(1)=.*|$(1)=$(2)|'

# generates enviroment variables. 
# also fills any secrets with randomized secrets using openssl
env-gen:
	@echo "$(ENV)" | grep -Eq '^[a-z][a-z0-9_-]*$$' && test "$(ENV)" != "dist" || \
		(echo "Invalid ENV. Usage: make env-gen ENV=dev"; exit 1)
	@test -f .env.dist || (echo "Error: .env.dist not found."; exit 1)
	@test ! -e .env.$(ENV) || (echo "Error: .env.$(ENV) already exists."; exit 1)
	@sed \
		$(call replace-env,APP_ENV,$(ENV)) \
		$(call replace-env,APP_SECRET,$(call random-secret,32)) \
		$(call replace-env,JWT_PASSPHRASE,$(call random-secret,32)) \
		$(call replace-env,MYSQL_PASSWORD,$(call random-secret,16)) \
		$(call replace-env,MYSQL_ROOT_PASSWORD,$(call random-secret,16)) \
		.env.dist > .env.$(ENV)
	@echo "Generated .env.$(ENV)"

# Compose reads the same per-environment file: make up ENV=dev | make up ENV=prod
# prod uses compose.yaml alone; any other environment also gets compose.override.yaml.
COMPOSE = docker compose --env-file .env.$(ENV) $(if $(filter prod,$(ENV)),-f compose.yaml)

up:
	@test -f .env.$(ENV) || (echo "Error: .env.$(ENV) not found. Run: make env-gen ENV=$(ENV)"; exit 1)
	$(COMPOSE) up -d --build --wait

down:
	@test -f .env.$(ENV) || (echo "Error: .env.$(ENV) not found."; exit 1)
	$(COMPOSE) down
