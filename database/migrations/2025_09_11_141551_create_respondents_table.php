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
        Schema::create('respondents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('questionnaire_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('npm')->nullable(); // NPM untuk mahasiswa
            $table->string('email')->nullable();
            $table->enum('respondent_type', ['mahasiswa', 'dosen', 'staf', 'alumni', 'stakeholder']);
            $table->string('faculty')->nullable();
            $table->string('department')->nullable(); // jurusan/bagian
            $table->string('session_token')->unique(); // untuk mencegah pengisian berulang
            $table->timestamp('submitted_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('respondents');
    }
};
