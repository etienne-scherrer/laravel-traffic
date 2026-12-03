<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

use function Pest\Laravel\artisan;

function firstMigrationPath(): string
{
    return dirname(__DIR__, 2).'/database/migrations/2026_11_24_125725_create_traffic_tables.php';
}

it('creates both tables with host in the unique keys', function () {
    artisan('migrate')->assertSuccessful();

    $day = fn (string $host) => DB::table('traffic_days')->insert([
        'date' => '2026-12-01', 'host' => $host, 'views' => 1, 'visitors' => 1,
    ]);
    $page = fn (string $host, string $path) => DB::table('traffic_pages')->insert([
        'date' => '2026-12-01', 'host' => $host, 'path' => $path, 'views' => 1, 'visitors' => 1,
    ]);

    $day('a.test');
    $day('b.test');
    expect(fn () => $day('a.test'))->toThrow(UniqueConstraintViolationException::class);

    $page('a.test', '/');
    $page('b.test', '/');
    $page('a.test', '/x');
    expect(fn () => $page('a.test', '/'))->toThrow(UniqueConstraintViolationException::class);
});

it('fills host on rows that existed before', function () {
    artisan('migrate', ['--path' => firstMigrationPath(), '--realpath' => true])->assertSuccessful();

    expect(Schema::hasColumn('traffic_days', 'host'))->toBeFalse();

    DB::table('traffic_days')->insert(['date' => '2026-11-30', 'views' => 7, 'visitors' => 3]);
    DB::table('traffic_pages')->insert(['date' => '2026-11-30', 'path' => '/', 'views' => 5, 'visitors' => 2]);

    config(['app.url' => 'https://chlausezunft-obergoesgen.ch']);
    artisan('migrate')->assertSuccessful();

    $day = DB::table('traffic_days')->first();
    $page = DB::table('traffic_pages')->first();

    expect($day->host)->toBe('chlausezunft-obergoesgen.ch')
        ->and((int) $day->views)->toBe(7)
        ->and((int) $day->visitors)->toBe(3)
        ->and($page->host)->toBe('chlausezunft-obergoesgen.ch')
        ->and((int) $page->views)->toBe(5)
        ->and((int) $page->visitors)->toBe(2);
});

it('falls back to localhost when app.url has no host', function () {
    artisan('migrate', ['--path' => firstMigrationPath(), '--realpath' => true])->assertSuccessful();
    DB::table('traffic_days')->insert(['date' => '2026-11-30', 'views' => 1, 'visitors' => 1]);

    config(['app.url' => 'not a url']);
    artisan('migrate')->assertSuccessful();

    expect(DB::table('traffic_days')->value('host'))->toBe('localhost');
});

it('leaves tables that already exist untouched when the first migration runs', function () {
    Schema::create('traffic_days', function ($table) {
        $table->id();
        $table->date('date')->unique();
        $table->unsignedInteger('views')->default(0);
        $table->unsignedInteger('visitors')->default(0);
        $table->timestamps();
    });
    DB::table('traffic_days')->insert(['date' => '2026-11-30', 'views' => 4, 'visitors' => 2]);

    artisan('migrate', ['--path' => firstMigrationPath(), '--realpath' => true])->assertSuccessful();

    expect(DB::table('traffic_days')->count())->toBe(1)
        ->and(Schema::hasTable('traffic_pages'))->toBeTrue();
});

it('rolls the host migration back to the old unique keys', function () {
    artisan('migrate')->assertSuccessful();
    artisan('migrate:rollback', ['--step' => 1])->assertSuccessful();

    expect(Schema::hasColumn('traffic_days', 'host'))->toBeFalse();

    $insert = fn () => DB::table('traffic_days')->insert(['date' => '2026-12-01', 'views' => 1, 'visitors' => 1]);
    $insert();
    expect($insert)->toThrow(UniqueConstraintViolationException::class);
});

it('reruns the host migration after the old unique key was already dropped', function () {
    artisan('migrate', ['--path' => firstMigrationPath(), '--realpath' => true])->assertSuccessful();

    Schema::table('traffic_days', fn (Blueprint $table) => $table->dropUnique('traffic_days_date_unique'));

    artisan('migrate')->assertSuccessful();

    expect(Schema::hasIndex('traffic_days', ['date', 'host'], 'unique'))->toBeTrue()
        ->and(Schema::hasIndex('traffic_pages', ['date', 'host', 'path'], 'unique'))->toBeTrue();
});

it('reruns the host migration after it already completed', function () {
    artisan('migrate')->assertSuccessful();

    DB::table('migrations')->where('migration', '2026_12_03_000001_add_host_to_traffic_tables')->delete();

    artisan('migrate')->assertSuccessful();

    expect(Schema::hasIndex('traffic_days', ['date', 'host'], 'unique'))->toBeTrue()
        ->and(Schema::hasIndex('traffic_days', 'traffic_days_date_unique'))->toBeFalse();
});
