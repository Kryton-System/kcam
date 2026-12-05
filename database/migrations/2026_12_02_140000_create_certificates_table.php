<?php

declare(strict_types=1);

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
        Schema::create('certificate_sequences', function (Blueprint $table): void {
            $table->foreignId('school_id')->constrained('schools')->restrictOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedBigInteger('next_no')->default(1);

            $table->primary(['school_id', 'year']);
        });

        Schema::create('certificates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->string('serial_no', 40);
            $table->string('type', 30);
            $table->date('issued_on');
            $table->date('leaving_date')->nullable();
            $table->string('conduct', 100)->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['school_id', 'serial_no']);
            $table->index(['school_id', 'student_id', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('certificate_sequences');
    }
};
