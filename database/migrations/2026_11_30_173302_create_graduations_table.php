<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('graduations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('belt', 10);
            $table->unsignedTinyInteger('degree')->default(0);
            $table->date('graduated_at');
            $table->foreignId('professor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'graduated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('graduations');
    }
};
