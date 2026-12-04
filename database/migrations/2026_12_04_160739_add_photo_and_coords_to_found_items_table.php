<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            if (!Schema::hasColumn('reports', 'photo')) {
                $table->string('photo')->nullable();
            }
            if (!Schema::hasColumn('reports', 'latitude')) {
                $table->decimal('latitude', 10, 8)->nullable();
            }
            if (!Schema::hasColumn('reports', 'longitude')) {
                $table->decimal('longitude', 11, 8)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $cols = array_filter(['photo', 'latitude', 'longitude'], fn($col) => Schema::hasColumn('reports', $col));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
