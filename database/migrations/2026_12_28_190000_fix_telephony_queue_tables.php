<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Create the click-to-call tables where missing and add what the call queue needs.
     * Safe on a database where these tables already exist: nothing is dropped or retyped.
     */
    public function up(): void
    {
        DB::unprepared("
            CREATE SCHEMA IF NOT EXISTS crm;

            CREATE TABLE IF NOT EXISTS crm.call_requests (
                id          BIGSERIAL PRIMARY KEY,
                custom_ref  UUID NOT NULL UNIQUE,
                agent_ext   VARCHAR(6) NOT NULL,
                phone       VARCHAR(20) NOT NULL,
                lead_id     BIGINT,
                user_id     BIGINT,
                status      VARCHAR(20) NOT NULL DEFAULT 'queued',
                error       VARCHAR(255),
                created_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
                updated_at  TIMESTAMPTZ NOT NULL DEFAULT now()
            );
            ALTER TABLE crm.call_requests
                ADD COLUMN IF NOT EXISTS lead_ref            VARCHAR(50),
                ADD COLUMN IF NOT EXISTS claimed_at          TIMESTAMPTZ,
                ADD COLUMN IF NOT EXISTS originated_at       TIMESTAMPTZ,
                ADD COLUMN IF NOT EXISTS hangup_requested_at TIMESTAMPTZ,
                ADD COLUMN IF NOT EXISTS hangup_claimed_at   TIMESTAMPTZ;

            CREATE TABLE IF NOT EXISTS crm.call_logs (
                id              BIGSERIAL PRIMARY KEY,
                client_ref      UUID NOT NULL UNIQUE,
                user_id         BIGINT NOT NULL,
                lead_id         BIGINT,
                agent_number    VARCHAR(20),
                destination     VARCHAR(20) NOT NULL,
                vendor_call_id  VARCHAR(100),
                status          VARCHAR(20) NOT NULL DEFAULT 'initiated',
                answered_at     TIMESTAMP,
                ended_at        TIMESTAMP,
                duration        INTEGER,
                hangup_cause    VARCHAR(100),
                recording_url   TEXT,
                recording_path  VARCHAR(500),
                recording_mime  VARCHAR(100),
                recording_bytes BIGINT,
                error           TEXT,
                created_at      TIMESTAMP,
                updated_at      TIMESTAMP
            );
            ALTER TABLE crm.call_logs ADD COLUMN IF NOT EXISTS lead_ref VARCHAR(50);

            CREATE TABLE IF NOT EXISTS crm.call_events (
                id          BIGSERIAL PRIMARY KEY,
                call_log_id BIGINT,
                event       VARCHAR(50) NOT NULL,
                payload     JSONB,
                created_at  TIMESTAMPTZ NOT NULL DEFAULT now()
            );

            CREATE TABLE IF NOT EXISTS crm.telecaller_extensions (
                emp_code   VARCHAR(255) PRIMARY KEY,
                extension  VARCHAR(6) NOT NULL UNIQUE CHECK (extension ~ '^[0-9]{3,6}$'),
                created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
                updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
            );

            -- Only the newest open request of each user may stay open, or the unique index below cannot be built
            UPDATE crm.call_requests SET status = 'failed', error = 'closed by upgrade', updated_at = now()
             WHERE status IN ('queued', 'claimed', 'originated')
               AND id NOT IN (SELECT max(id) FROM crm.call_requests
                               WHERE status IN ('queued', 'claimed', 'originated') AND user_id IS NOT NULL
                               GROUP BY user_id);

            CREATE UNIQUE INDEX IF NOT EXISTS call_requests_one_active_per_user
                ON crm.call_requests (user_id) WHERE status IN ('queued', 'claimed', 'originated');
        ");
    }

    /**
     * Remove only what this migration added; the call tables may be older than it, so they are kept.
     */
    public function down(): void
    {
        DB::unprepared('
            DROP INDEX IF EXISTS crm.call_requests_one_active_per_user;
            DROP TABLE IF EXISTS crm.telecaller_extensions;
            ALTER TABLE crm.call_requests DROP COLUMN IF EXISTS lead_ref;
            ALTER TABLE crm.call_logs DROP COLUMN IF EXISTS lead_ref;
        ');
    }
};
