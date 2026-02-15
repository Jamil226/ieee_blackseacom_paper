<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('device_id')->unique();       // ID_i
            $table->string('reg_token_hash');            // hash(S_i)
            $table->text('reg_token_enc')->nullable();   // encrypted S_i (for server-side state restore)
            $table->timestamp('registered_at');
            $table->timestamp('reg_expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('devices');
    }
};
