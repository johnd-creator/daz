## Goal
Decouple the raw sensor data collection infrastructure (PostgreSQL `qdb` and Python `sensor-collector`) from the main DAZ application to ensure that application deployments, restarts, or crashes do not interrupt the continuous ingestion of Modbus TCP sensor data.

## Constraints
- The `sensor-collector` script and PostgreSQL `qdb` database must remain online and untouched during DAZ application updates.
- The DAZ application (running in Docker/Sail) must still be able to query the `qdb` database to display and process raw sensor data.
- The solution should remain maintainable and easily deployable for production environments.

## Known context
- Currently, all 7 services (including Laravel, MariaDB, Redis, Nginx, Horizon, PostgreSQL, and Sensor Collector) share a single `docker-compose.yml` file.
- Running `docker-compose down` or `up -d --build` to update the Laravel app currently restarts or temporarily takes down the collector and PostgreSQL database.
- The Python collector is highly critical; lost seconds/minutes of data during app deployments break compliance or data integrity.

## Risks
- **Network Routing:** The isolated DAZ application (whether in Sail or its own Docker Compose) needs to reliably route to the separated PostgreSQL instance. If PostgreSQL is moved to the host OS, the app needs `host.docker.internal`. If PostgreSQL is moved to a separate Docker Compose network, the two networks must be bridged.
- **Deployment Divergence:** Moving from one repository/compose file to two separate deployments means two distinct CI/CD pipelines or deployment procedures.
- **Development Overhead:** Local development might become clunky if developers have to spin up the data-collection stack separately before working on the Laravel app.

## Options (2–4)

1. **Bare-Metal Host Separation**
   Install PostgreSQL directly on the host OS (e.g., via `apt-get install postgresql`) and run the Python `sensor-collector` as a `systemd` background service. The Laravel app runs in Docker/Sail and connects to `host.docker.internal:5432`.
   *Pros:* Absolute highest stability for data collection; immune to Docker daemon crashes.
   *Cons:* Very high setup friction; hard to replicate environments; upgrades to Postgres require manual OS-level package management.

2. **Split into Two Docker Compose Stacks (Recommended)**
   Keep everything containerized, but split the architecture into two distinct `docker-compose.yml` files (and ideally two repositories or subdirectories):
   - **Stack A (Data Collection):** Runs PostgreSQL `qdb` and `sensor-collector`.
   - **Stack B (Application):** Runs Laravel (or Sail), MariaDB, Redis, Horizon, and Nginx.
   Use an external Docker network (e.g., `daz-shared-network`) so Stack B can securely connect to Stack A's PostgreSQL container without taking it down during Stack B deployments.
   *Pros:* Retains all benefits of Docker (reproducibility, clean limits) while achieving 100% decoupling. Stack A stays running 24/7 while Stack B is updated.
   *Cons:* Requires one-time setup of external Docker networks.

3. **Multi-Environment Setup (Host for Prod, Docker for Dev)**
   Use Option 2 (Split Docker Compose) for local development so it's easy for engineers to spin up. In Production, use Option 1 (Bare-metal) or a managed database (AWS RDS) for PostgreSQL, and a dedicated VM/service for the Python script.
   *Pros:* Optimizes for both developer experience and production robustness.
   *Cons:* Infrastructure drift between development and production.

## Recommendation
**Option 2 (Split into Two Docker Compose Stacks)** is the most elegant solution. It directly solves your problem: you can deploy, restart, or destroy the Laravel application stack without ever touching the PostgreSQL container or the Python collector container. 

By keeping the collector in Docker, you avoid "dirtying" your host OS with Python environments and Postgres installations. You simply create a shared external Docker network that allows Laravel to talk to the `postgres-qdb` container.

## Acceptance criteria
- [ ] Determine whether to use Bare-Metal (Option 1) or Split Docker Compose (Option 2).
- [ ] If Option 2: Create a `docker-compose.data.yml` and a separate `docker-compose.app.yml`.
- [ ] Configure a shared external Docker network so the `daz-app` container can resolve the `postgres-qdb` container hostname.
- [ ] Test that bringing down the app stack does not interrupt the Python collector logs.
