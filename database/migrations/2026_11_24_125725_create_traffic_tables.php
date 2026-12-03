<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Same filename and shape as chlausenzunft's own migration, so that app sees it as already run.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('traffic_days')) {
            Schema::create('traffic_days', function (Blueprint $table) {
                $table->id();
                $table->date('date')->unique();
                $table->unsignedInteger('views')->default(0);
                $table->unsignedInteger('visitors')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('traffic_pages')) {
            Schema::create('traffic_pages', function (Blueprint $table) {
                $table->id();
                $table->date('date');
                $table->string('path', 255);
                $table->unsignedInteger('views')->default(0);
                $table->unsignedInteger('visitors')->default(0);
                $table->timestamps();

                $table->unique(['date', 'path']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('traffic_pages');
        Schema::dropIfExists('traffic_days');
    }
};
