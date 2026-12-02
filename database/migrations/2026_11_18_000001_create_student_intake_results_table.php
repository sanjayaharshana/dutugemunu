<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('student_intake_results', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->string('cert_no')->nullable();
            $table->string('child_name');
            $table->string('parent_name')->nullable();
            $table->string('religion')->nullable();
            $table->string('gender')->nullable();
            $table->unsignedSmallInteger('marks');
            $table->timestamps();

            $table->index('year');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_intake_results');
    }
};
