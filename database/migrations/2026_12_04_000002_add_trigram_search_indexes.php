<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const INDEXES = [
        'CREATE INDEX tools_name_trgm_idx ON tools USING gin (name gin_trgm_ops)',
        'CREATE INDEX tools_code_trgm_idx ON tools USING gin (code gin_trgm_ops)',
        'CREATE INDEX tools_serial_number_trgm_idx ON tools USING gin (serial_number gin_trgm_ops)',
        'CREATE INDEX tool_loans_borrower_name_trgm_idx ON tool_loans USING gin (borrower_name gin_trgm_ops)',
        'CREATE INDEX tool_loans_borrower_id_number_trgm_idx ON tool_loans USING gin (borrower_id_number gin_trgm_ops)',
        'CREATE INDEX tool_loans_department_trgm_idx ON tool_loans USING gin (department gin_trgm_ops)',
        'CREATE INDEX warehouses_name_trgm_idx ON warehouses USING gin (name gin_trgm_ops)',
        'CREATE INDEX warehouses_location_trgm_idx ON warehouses USING gin (location gin_trgm_ops)',
        'CREATE INDEX users_name_trgm_idx ON users USING gin (name gin_trgm_ops)',
        'CREATE INDEX users_surname_trgm_idx ON users USING gin (surname gin_trgm_ops)',
        'CREATE INDEX external_attentions_location_trgm_idx ON external_attentions USING gin (location gin_trgm_ops)',
        'CREATE INDEX external_attentions_description_trgm_idx ON external_attentions USING gin (description gin_trgm_ops)',
        'CREATE INDEX local_works_work_name_trgm_idx ON local_works USING gin (work_name gin_trgm_ops)',
        'CREATE INDEX local_works_description_trgm_idx ON local_works USING gin (description gin_trgm_ops)',
        'CREATE INDEX audit_logs_action_trgm_idx ON audit_logs USING gin (action gin_trgm_ops)',
        'CREATE INDEX audit_logs_details_trgm_idx ON audit_logs USING gin (details gin_trgm_ops)',
    ];

    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');

        foreach (self::INDEXES as $index) {
            DB::statement($index);
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        foreach (self::INDEXES as $index) {
            preg_match('/CREATE INDEX (\\w+)/', $index, $matches);
            DB::statement('DROP INDEX IF EXISTS '.$matches[1]);
        }
    }
};
