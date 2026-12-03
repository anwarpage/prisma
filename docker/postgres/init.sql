-- Automatically create the dedicated PHPUnit test database on first container boot.
-- Primary database (prisma_bps) is created by POSTGRES_DB in docker-compose.yml.
SELECT 'CREATE DATABASE prisma_bps_test'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'prisma_bps_test')\gexec
