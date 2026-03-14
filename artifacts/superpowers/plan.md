## Goal
Split the current monolithic `docker-compose.yml` into two separate stacks (Data Collection and Application) so the `sensor-collector` and `postgres-qdb` can run continuously without being affected by application updates or restarts.

## Assumptions
- The application stack (`daz-app` and `daz-horizon`) must be able to query the `postgres-qdb` container running in the data stack.
- Both stacks will run on the same Docker host.
- A shared external Docker network (e.g., `daz-shared-network`) will be used to allow cross-stack communication.
- The `.env` variables for the application will remain largely the same, pointing to `postgres-qdb` which will be resolvable via the shared Docker network.
sa
## Plan

### Step 1: Create the Data Collection Stack
- **Files:** `docker-compose.data.yml` (New)
- **Change:** Extract `postgres-qdb` and `sensor-collector` services from the main `docker-compose.yml` into this new file. Define a custom bridge network `daz-shared-network` and set it to `attachable` or define it normally so the app stack can join it. Define volumes for `postgres-data` and `sensor-collector-logs`.
- **Verify:** Run `docker-compose -f docker-compose.data.yml config` to ensure the syntax is valid.

### Step 2: Create the Application Stack
- **Files:** `docker-compose.app.yml` (New)
- **Change:** Extract `daz-app`, `daz-nginx`, `daz-horizon`, `mariadb`, and `redis` services from the main `docker-compose.yml`. Configure the network block to use the external `daz-shared-network` created by the data stack. Remove `postgres-qdb` and `sensor-collector` from the file. Remove the `depends_on: postgres-qdb` block from `daz-app` and `daz-horizon`, or adjust it to reflect an external service dependency (Docker Compose allows depending on external network containers if they are running, but usually it's best to handle connection retries in the app).
- **Verify:** Run `docker-compose -f docker-compose.app.yml config` to ensure the syntax is valid.

### Step 3: Deprecate the old docker-compose.yml
- **Files:** `docker-compose.yml` (Modified)
- **Change:** Rename or backup the old `docker-compose.yml` to `docker-compose.yml.bak` to prevent accidental monolithic launches. Note: In reality, we will likely just delete it or rename it as a reference.
- **Verify:** Ensure `docker-compose.yml` is no longer the default orchestration file.

## Risks & mitigations
- **Risk:** The Application stack cannot resolve the `postgres-qdb` hostname across stacks.
  - **Mitigation:** Ensure both compose files explicitly attach their services to the exact same external network name (`daz-shared-network`) and that aliases are properly configured if needed. Docker's internal DNS handles routing by container name natively when on the same custom bridge network.
- **Risk:** Bringing down the Data stack accidentally deletes the external network needed by the App stack.
  - **Mitigation:** Create the network manually via `docker network create daz-shared-network` and define it as `external: true` in *both* compose files, so Docker Compose never attempts to delete it during teardown.

## Rollback plan
- Stop both new stacks: `docker-compose -f docker-compose.app.yml down` and `docker-compose -f docker-compose.data.yml down`.
- Restore the original `docker-compose.yml` from `docker-compose.yml.bak`.
- Run `docker-compose up -d` to bring the monolithic stack back online.
