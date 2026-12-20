<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('houses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('farm_id')->constrained('farms')->restrictOnDelete();
            $table->string('name');
            $table->string('code');
            $table->string('status')->default('active');
            $table->text('description')->nullable();
            $table->string('environment_type')->nullable();
            $table->string('housing_system')->nullable();
            $table->string('floor_type')->nullable();
            $table->string('house_function')->nullable();
            $table->string('chicken_type')->nullable();
            $table->decimal('length_m', 8, 2)->nullable();
            $table->decimal('width_m', 8, 2)->nullable();
            $table->decimal('side_height_m', 8, 2)->nullable();
            $table->string('roof_type')->nullable();
            $table->decimal('roof_ridge_height_m', 8, 2)->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->string('ventilation_type')->nullable();
            $table->string('feeding_system')->nullable();
            $table->string('drinking_system')->nullable();
            $table->timestamps();

            $table->unique(['farm_id', 'code']);
            $table->index(['company_id', 'farm_id', 'status']);
        });

        Schema::table('livestocks', function (Blueprint $table): void {
            $table->foreignId('house_id')
                ->nullable()
                ->after('farm_id')
                ->constrained('houses')
                ->restrictOnDelete();
            $table->index(['house_id', 'status']);

            $table->dropForeign(['farm_id']);
            $table->foreign('farm_id')->references('id')->on('farms')->restrictOnDelete();
        });

        $farmsWithLivestock = DB::table('farms')
            ->whereIn('id', DB::table('livestocks')->select('farm_id'))
            ->orderBy('id')
            ->get(['id', 'company_id', 'capacity']);

        foreach ($farmsWithLivestock as $farm) {
            $houseId = DB::table('houses')->insertGetId([
                'company_id' => $farm->company_id,
                'farm_id' => $farm->id,
                'name' => 'Legacy House',
                'code' => 'LEGACY',
                'status' => 'active',
                'description' => 'Generated from existing livestock-to-farm assignments.',
                'capacity' => $farm->capacity,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('livestocks')
                ->where('farm_id', $farm->id)
                ->whereNull('house_id')
                ->update(['house_id' => $houseId]);
        }
    }

    public function down(): void
    {
        Schema::table('livestocks', function (Blueprint $table): void {
            $table->dropForeign(['house_id']);
            $table->dropIndex(['house_id', 'status']);
            $table->dropColumn('house_id');

            $table->dropForeign(['farm_id']);
            $table->foreign('farm_id')->references('id')->on('farms')->cascadeOnDelete();
        });

        Schema::dropIfExists('houses');
    }
};
