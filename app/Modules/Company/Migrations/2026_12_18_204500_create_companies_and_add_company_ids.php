<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $companyId = DB::table('companies')->insertGetId([
            'name' => 'Erby Lintas Inovasi',
            'slug' => 'erby-lintas-inovasi',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (['users', 'farms', 'livestocks', 'daily_productions', 'expenses', 'inventories', 'health_records'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->unsignedBigInteger('company_id')->nullable()->index();
            });

            DB::table($tableName)->whereNull('company_id')->update([
                'company_id' => $companyId,
            ]);

            Schema::table($tableName, function (Blueprint $table): void {
                $table->unsignedBigInteger('company_id')->nullable(false)->change();
                $table->foreign('company_id')->references('id')->on('companies')->restrictOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['users', 'farms', 'livestocks', 'daily_productions', 'expenses', 'inventories', 'health_records'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropForeign(['company_id']);
                $table->dropColumn('company_id');
            });
        }

        Schema::dropIfExists('companies');
    }
};
