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

        $keys = [
            'traffic_days' => ['traffic_days_date_unique', ['date', 'host']],
            'traffic_pages' => ['traffic_pages_date_path_unique', ['date', 'host', 'path']],
        ];

        // MariaDB commits each schema change on its own, so a failed run can leave a key dropped or added and the rerun must skip it.
        foreach ($keys as $name => [$oldKey, $newKey]) {
            $dropsOldKey = Schema::hasIndex($name, $oldKey);
            $addsNewKey = ! Schema::hasIndex($name, $newKey, 'unique');

            Schema::table($name, function (Blueprint $table) use ($oldKey, $newKey, $dropsOldKey, $addsNewKey) {
                $table->string('host', 255)->nullable(false)->change();

                if ($dropsOldKey) {
                    $table->dropUnique($oldKey);
                }

                if ($addsNewKey) {
                    $table->unique($newKey);
                }
            });
        }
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
