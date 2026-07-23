<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('error_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignUuid('upload_id')->constrained('uploads', 'uuid')->onDelete('cascade');

            $table->foreignId('import_record_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('level')
                ->default('error');

            $table->string('exception')
                ->nullable();

            $table->text('message');

            $table->json('context')
                ->nullable();

            $table->timestamps();

            $table->index([
                'upload_id',
                'created_at',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('error_logs');
    }
};