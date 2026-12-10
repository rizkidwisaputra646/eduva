<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('bank_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('source_question_id');
            $table->string('topic');
            $table->string('difficulty');
            $table->json('content');
            $table->unique(['course_id', 'source_question_id']);
        });
        Schema::table('questions', function (Blueprint $t) {
            $t->unsignedBigInteger('bank_question_id')->nullable();
            $t->unique(['quiz_id', 'bank_question_id']);
            $t->string('bank_topic')->nullable();
            $t->string('difficulty')->nullable();
        });
        Schema::table('quizzes', function (Blueprint $t) {
            $t->unsignedInteger('packet_size')->nullable();
            $t->boolean('forward_only')->default(false);
        });
        Schema::table('exam_sessions', fn (Blueprint $t) => $t->unsignedInteger('question_cursor')->default(0));
        Schema::table('exam_sessions', fn (Blueprint $t) => $t->json('question_packet')->nullable());
    }

    public function down(): void
    {
        Schema::table('exam_sessions', fn (Blueprint $t) => $t->dropColumn('question_packet'));
        Schema::table('exam_sessions', fn (Blueprint $t) => $t->dropColumn('question_cursor'));
        Schema::table('quizzes', fn (Blueprint $t) => $t->dropColumn(['packet_size', 'forward_only']));
        Schema::table('questions', fn (Blueprint $t) => $t->dropUnique(['quiz_id', 'bank_question_id']));
        Schema::table('questions', fn (Blueprint $t) => $t->dropColumn(['bank_question_id', 'bank_topic', 'difficulty']));
        Schema::dropIfExists('bank_questions');
    }
};
