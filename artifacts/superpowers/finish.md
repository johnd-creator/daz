# Execution Summary: Split Docker Compose

## Review Pass
- **Blocker:** None. Both stacks valid YAML and properly linked via external network.
- **Major:** None.
- **Minor:** None.
- **Nit:** Developers will now need to run `docker network create daz-shared-network` locally if setting up from scratch on a new machine.

## Summary of Changes
- Created `daz-shared-network` Docker bridge network.
- Created `docker-compose.data.yml` to isolate `postgres-qdb` and `sensor-collector` so data ingestion runs 24/7 without being affected by app restarts.
- Created `docker-compose.app.yml` containing the Laravel application, horizon, nginx, redis, and mariadb. Modified `postgres-qdb` environment references to route over the shared network by its container hostname.
- Deprecated `docker-compose.yml` by renaming it to `docker-compose.yml.bak` to prevent accidental monolithic launches.

## Verification Commands Run & Results
- `docker-compose -f docker-compose.data.yml config` -> **Passed**
- `docker-compose -f docker-compose.app.yml config` -> **Passed**
- `mv docker-compose.yml docker-compose.yml.bak` -> **Passed**

## Follow-ups / Manual Validation
To spin up the new architecture:
1. Ensure the shared network exists: `docker network create daz-shared-network`
2. Start the Data stack: `docker-compose -f docker-compose.data.yml up -d`
3. Start the Application stack: `docker-compose -f docker-compose.app.yml up -d`

You can now restart/rebuild the application stack at any time without interrupting the data collector logs.
