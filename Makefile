.PHONY: env-gen

random-secret = $(shell openssl rand -hex $(1))
replace-env = -e 's|^$(1)=.*|$(1)=$(2)|'

# generates enviroment variables. also fills any secrets with randomized secrets using openssl
env-gen:
	@echo "$(ENV)" | grep -Eq '^[a-z][a-z0-9_-]*$$' && test "$(ENV)" != "dist" || \
		(echo "Invalid ENV. Usage: make env-gen ENV=dev"; exit 1)
	@test -f .env.dist || (echo "Error: .env.dist not found."; exit 1)
	@test ! -e .env.$(ENV) || (echo "Error: .env.$(ENV) already exists."; exit 1)
	@sed \
		$(call replace-env,APP_ENV,$(ENV)) \
		$(call replace-env,APP_SECRET,$(call random-secret,32)) \
		.env.dist > .env.$(ENV)
	@echo "Generated .env.$(ENV)"