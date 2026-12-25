<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('is_staff')->default(false);
        });
        Schema::create('datasets', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->text('source');
            $t->text('coverage');
            $t->string('unit');
            $t->string('access');
            $t->timestamps();
        });
        Schema::create('batches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('dataset_id')->constrained();
            $t->string('filename');
            $t->string('digest');
            $t->string('path');
            $t->json('headers');
            $t->json('records');
            $t->json('mapping')->nullable();
            $t->timestamps();
            $t->unique(['dataset_id', 'digest']);
        });
        Schema::create('releases', function (Blueprint $t) {
            $t->id();
            $t->foreignId('dataset_id')->constrained();
            $t->unsignedInteger('number');
            $t->json('points');
            $t->json('batch_ids');
            $t->timestamps();
            $t->unique(['dataset_id', 'number']);
        });
        Schema::create('charts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('dataset_id')->constrained();
            $t->uuid('slug')->unique();
            $t->timestamps();
        });
        Schema::create('editions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('chart_id')->constrained();
            $t->foreignId('release_id')->constrained();
            $t->unsignedInteger('number');
            $t->string('title');
            $t->string('colour');
            $t->string('template');
            $t->string('renderer');
            $t->timestamps();
            $t->unique(['chart_id', 'number']);
        });
    }

    public function down(): void
    {
        foreach (['editions', 'charts', 'releases', 'batches', 'datasets'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('is_staff'));
    }
};
