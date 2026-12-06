<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_services', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('port');
            $table->string('protocol')->default('tcp');
            $table->string('state')->default('open');
            $table->string('service')->nullable();
            $table->string('product')->nullable();
            $table->string('version')->nullable();
            $table->text('banner')->nullable();
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->foreignId('scan_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['asset_id', 'port', 'protocol']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_services');
    }
};
