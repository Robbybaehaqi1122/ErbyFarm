<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('farms', function (Blueprint $table): void {
            $table->string('farm_code')->nullable();
            $table->text('address')->nullable();
            $table->text('description')->nullable();
            $table->integer('capacity')->nullable()->change();
        });

        DB::table('farms')
            ->whereNull('farm_code')
            ->orderBy('id')
            ->chunkById(500, function ($farms): void {
                foreach ($farms as $farm) {
                    DB::table('farms')
                        ->where('id', $farm->id)
                        ->update(['farm_code' => 'FARM-'.$farm->id]);
                }
            });

        Schema::table('farms', function (Blueprint $table): void {
            $table->string('farm_code')->nullable(false)->change();
            $table->unique(['company_id', 'farm_code']);
        });
    }

    public function down(): void
    {
        if (DB::table('farms')->whereNull('capacity')->exists()) {
            throw new LogicException('Cannot make farms.capacity required while farms have no capacity.');
        }

        Schema::table('farms', function (Blueprint $table): void {
            $table->dropUnique(['company_id', 'farm_code']);
            $table->dropColumn(['farm_code', 'address', 'description']);
            $table->integer('capacity')->nullable(false)->change();
        });
    }
};
