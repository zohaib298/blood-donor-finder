<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donors', function (Blueprint $table) {
            $table->id();
            $table->string('key', 32)->unique();
            $table->string('visitor', 32)->nullable()->index();
            $table->string('name', 60);
            $table->string('blood_group', 3);
            $table->string('city', 30);
            $table->string('area', 60);
            $table->decimal('lat', 8, 4);
            $table->decimal('lng', 8, 4);
            $table->date('last_donated_on')->nullable();
            $table->unsignedSmallInteger('donations')->default(0);
            $table->unsignedTinyInteger('reply_rate')->default(80);
            $table->boolean('paused')->default(false);
            $table->timestamps();
            $table->index(['city', 'blood_group']);
        });

        Schema::create('blood_requests', function (Blueprint $table) {
            $table->id();
            $table->string('token', 32)->unique();
            $table->string('visitor', 32)->nullable()->index();
            $table->string('blood_group', 3);
            $table->unsignedTinyInteger('units');
            $table->string('hospital', 100);
            $table->string('city', 30);
            $table->string('area', 60);
            $table->decimal('lat', 8, 4);
            $table->decimal('lng', 8, 4);
            $table->string('needed', 10);
            $table->json('confirmed')->nullable();
            $table->boolean('closed')->default(false);
            $table->timestamps();
            $table->index(['city', 'closed']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blood_requests');
        Schema::dropIfExists('donors');
    }
};
