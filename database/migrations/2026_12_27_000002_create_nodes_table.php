<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('nodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('address');
            $table->boolean('is_healthy')->default(true);
            $table->unsignedSmallInteger('weight')->default(1);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('nodes'); }
};
