<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_generated_records', function (Blueprint $table) {
            $table->id();
            $table->string('record_key')->unique();
            $table->string('table_name', 100);
            $table->unsignedBigInteger('record_id');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['table_name', 'record_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_generated_records');
    }
};
