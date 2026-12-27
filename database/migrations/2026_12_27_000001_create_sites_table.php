<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('city');
            $table->string('code', 12)->unique();
            $table->boolean('is_healthy')->default(true);
            $table->unsignedSmallInteger('weight')->default(1);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('sites'); }
};
