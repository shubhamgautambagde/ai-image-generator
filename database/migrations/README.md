# Migrations

- `001_baseline.sql` — full baseline schema mirroring `database/schema.sql` (InnoDB, utf8mb4, UTC timestamps).
- Apply subsequent changes as `002_description.sql`, `003_description.sql`, ... and record them in `docs/deployment.md` §7.
- Always back up the database before applying a migration (see `docs/release_checklist.md`).
