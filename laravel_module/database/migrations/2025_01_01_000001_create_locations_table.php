<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('address')->nullable();
            $table->boolean('active')->default(true);
            $table->boolean('terms_agreed')->default(false);
            $table->string('signer_name')->nullable();
            $table->timestamp('agreed_at')->nullable();
            $table->longText('signature_data')->nullable(); // base64 data URL
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};