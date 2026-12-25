<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('indicator_id')->constrained()->cascadeOnDelete();
            $table->date('observed_on');
            $table->decimal('value', 18, 4);
            $table->timestamps();

            // Also serves the date-range queries on a single indicator.
            $table->unique(['indicator_id', 'observed_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_points');
    }
};
