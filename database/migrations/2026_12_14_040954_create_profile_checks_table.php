<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profile_checks', function (Blueprint $table) {
            $table->id();
            $table->string('username')->unique();
            $table->string('name')->nullable();
            $table->string('avatar_url');
            $table->string('persona_title');
            $table->integer('overall_score');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_checks');
    }
};
