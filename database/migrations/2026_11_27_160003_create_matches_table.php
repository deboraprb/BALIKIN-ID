<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lost_report_id')->constrained('reports')->restrictOnDelete();
            $table->foreignId('found_report_id')->constrained('reports')->restrictOnDelete();
            $table->string('status', 20)->default('proposed');
            $table->decimal('confidence_score', 5, 4)->nullable();
            $table->string('source', 10)->default('system');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['lost_report_id', 'found_report_id']);
            $table->index(['status', 'confidence_score']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matches');
    }
};
