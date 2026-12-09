<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applicants', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->string('name', 120)->index();
            $table->string('email', 120);
            $table->string('phone', 30);
            $table->decimal('teaching_experience_years', 4, 1)->unsigned();
            $table->string('education_level', 100);
            $table->unsignedTinyInteger('age');
            $table->unsignedTinyInteger('certificate_count');
            $table->unsignedTinyInteger('schedule_days_per_week');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applicants');
    }
};
