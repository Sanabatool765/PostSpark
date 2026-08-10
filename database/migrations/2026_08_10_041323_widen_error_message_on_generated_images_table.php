<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * VARCHAR(255) truncates verbose provider error bodies (e.g. Hugging
     * Face's JSON error responses), and MySQL strict mode rejects the insert
     * outright rather than silently truncating - so a failed generation's
     * error was never recorded at all. Raw SQL because doctrine/dbal (needed
     * for Schema::table()->change()) isn't installed in this project.
     */
    public function up(): void
    {
        // SQLite (used in tests) has no fixed-length VARCHAR enforcement to begin
        // with - a declared length is advisory only, so there's nothing to widen
        // there. MySQL's MODIFY syntax also isn't valid SQLite DDL.
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE generated_images MODIFY error_message TEXT NULL');
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE generated_images MODIFY error_message VARCHAR(255) NULL');
        }
    }
};
