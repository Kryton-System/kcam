<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Exam routine (one paper per class and subject) and the weekly class routine (period timetable).
     */
    public function up(): void
    {
        Schema::create('exam_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained('exams')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->date('exam_date');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->string('room', 50)->nullable();
            $table->timestamps();

            $table->unique(['exam_id', 'class_id', 'subject_id']);
            $table->index(['school_id', 'exam_id', 'class_id']);
        });

        Schema::create('class_routines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('section_id')->constrained('sections')->cascadeOnDelete();
            $table->unsignedTinyInteger('day');
            $table->unsignedTinyInteger('period');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->string('room', 50)->nullable();
            $table->timestamps();

            $table->unique(['academic_year_id', 'section_id', 'day', 'period']);
            $table->index(['school_id', 'class_id', 'section_id']);
            $table->index(['school_id', 'staff_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_routines');
        Schema::dropIfExists('exam_schedules');
    }
};
