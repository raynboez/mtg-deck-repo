<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendar_availability', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained(table: 'users', column: 'user_id')->cascadeOnDelete();
            $table->date('date');
            $table->string('status', 10);
            $table->timestamps();
            $table->unique(['user_id', 'date']);
        });

        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('title', 160);
            $table->string('color', 20)->default('violet');
            $table->boolean('repeat_annually')->default(false);
            $table->foreignId('created_by')->constrained(table: 'users', column: 'user_id')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_events');
        Schema::dropIfExists('calendar_availability');
    }
};
