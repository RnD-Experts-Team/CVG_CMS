<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0)->after('featured');
        });

        // Keep today's ordering (by id) for existing projects.
        DB::table('projects')->orderBy('id')->pluck('id')->each(function ($id, $i) {
            DB::table('projects')->where('id', $id)->update(['sort_order' => $i + 1]);
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
    }
};
