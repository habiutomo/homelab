<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('route_events', function (Blueprint $table) {
            $table->id();
            $table->enum('mode', ['server', 'site']);
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('node_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('status', ['routed', 'unavailable']);
            $table->string('message');
            $table->timestamps();
            $table->index(['mode', 'created_at']);
        });
    }
    public function down(): void { Schema::dropIfExists('route_events'); }
};
