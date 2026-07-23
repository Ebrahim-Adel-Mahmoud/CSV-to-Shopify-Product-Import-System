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
        Schema::create('import_records', function (Blueprint $table) {
            $table->id();

            $table->foreignUuid('upload_id')->constrained('uploads', 'uuid')->onDelete('cascade');
            $table->foreignId('product_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('shopify_product_id')->nullable();

            $table->unsignedInteger('row_number');

            $table->string('status')
                ->default('pending')
                ->index();

            $table->unsignedTinyInteger('attempts')
                ->default(0);

            $table->text('error_message')->nullable();

            $table->timestamp('processed_at')->nullable();

            $table->timestamps();

            $table->unique([
                'upload_id',
                'row_number',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('import_records');
    }
};
