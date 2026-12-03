<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            $host = 'localhost';
        }

        foreach (['traffic_days', 'traffic_pages'] as $name) {
            if (Schema::hasColumn($name, 'host')) {
                continue;
            }

            Schema::table($name, function (Blueprint $table) {
                $table->string('host', 255)->nullable()->after('date');
            });

            DB::table($name)->update(['host' => $host]);
        }

        // Old code may still write rows without a host between the fill above and the NOT NULL change.
        DB::table('traffic_days')->whereNull('host')->update(['host' => $host]);
        DB::table('traffic_pages')->whereNull('host')->update(['host' => $host]);

        Schema::table('traffic_days', function (Blueprint $table) {
            $table->string('host', 255)->nullable(false)->change();
            $table->dropUnique('traffic_days_date_unique');
            $table->unique(['date', 'host']);
        });

        Schema::table('traffic_pages', function (Blueprint $table) {
            $table->string('host', 255)->nullable(false)->change();
            $table->dropUnique('traffic_pages_date_path_unique');
            $table->unique(['date', 'host', 'path']);
        });
    }

    public function down(): void
    {
        Schema::table('traffic_days', function (Blueprint $table) {
            $table->dropUnique(['date', 'host']);
            $table->unique('date');
            $table->dropColumn('host');
        });

        Schema::table('traffic_pages', function (Blueprint $table) {
            $table->dropUnique(['date', 'host', 'path']);
            $table->unique(['date', 'path']);
            $table->dropColumn('host');
        });
    }
};
