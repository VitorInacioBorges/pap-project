<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_cargo_check');
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_cargo_check CHECK (cargo::text = ANY (ARRAY['medico'::character varying, 'enfermeiro'::character varying, 'secretario'::character varying, 'admin'::character varying, 'academico'::character varying]::text[]))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_cargo_check');
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_cargo_check CHECK (cargo::text = ANY (ARRAY['medico'::character varying, 'enfermeiro'::character varying, 'secretario'::character varying, 'admin'::character varying]::text[]))");
        }
    }
};
