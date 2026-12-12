<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            if (! Schema::hasColumn('reports', 'color')) {
                $table->string('color', 50)->nullable()->after('description');
            }
            if (! Schema::hasColumn('reports', 'additional_info')) {
                $table->text('additional_info')->nullable()->after('color');
            }
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $columns = array_filter(
                ['color', 'additional_info'],
                fn (string $column) => Schema::hasColumn('reports', $column)
            );

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
