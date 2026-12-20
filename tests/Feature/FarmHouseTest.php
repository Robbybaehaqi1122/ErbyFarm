<?php

namespace Tests\Feature;

use App\Modules\Company\Models\Company;
use App\Modules\Farm\Models\Farm;
use App\Modules\Farm\Models\House;
use App\Modules\Livestock\Models\Livestock;
use App\Modules\User\Database\Seeders\RoleSeeder;
use App\Modules\User\Enums\Role;
use App\Modules\User\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FarmHouseTest extends TestCase
{
    use RefreshDatabase;

    protected Farm $farm;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->withHeader('Origin', 'http://localhost');

        $user = User::factory()->create();
        $user->assignRole(Role::Admin->value);
        Sanctum::actingAs($user);

        $this->farm = Farm::create([
            'name' => 'Bandung Farm',
            'farm_code' => 'BDG-01',
            'address' => 'Bandung',
            'status' => 'active',
        ]);
    }

    public function test_admin_can_create_list_and_update_a_house_with_positive_dimensions(): void
    {
        $response = $this->postJson("/api/farms/{$this->farm->id}/houses", $this->housePayload());

        $response->assertCreated()
            ->assertJsonPath('data.name', 'House A01')
            ->assertJsonPath('data.code', 'A01')
            ->assertJsonPath('data.farm_id', $this->farm->id)
            ->assertJsonPath('data.capacity', 5000);

        $houseId = $response->json('data.id');

        $this->getJson("/api/farms/{$this->farm->id}/houses/{$houseId}")
            ->assertOk()
            ->assertJsonPath('data.farm.name', 'Bandung Farm');

        $this->getJson("/api/farms/{$this->farm->id}/houses")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'A01');

        $this->patchJson("/api/farms/{$this->farm->id}/houses/{$houseId}", [
            'capacity' => 5200,
            'length_m' => 121.5,
        ])->assertOk()
            ->assertJsonPath('data.capacity', 5200)
            ->assertJsonPath('data.length_m', '121.50');

        $this->postJson("/api/farms/{$this->farm->id}/houses", [
            ...$this->housePayload(),
            'length_m' => 0,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('length_m');

        $this->postJson("/api/farms/{$this->farm->id}/houses", $this->housePayload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');
    }

    public function test_house_and_farm_deletion_are_blocked_when_livestock_is_assigned(): void
    {
        $house = House::create([
            ...$this->housePayload(),
            'company_id' => $this->farm->company_id,
            'farm_id' => $this->farm->id,
        ]);

        $livestock = Livestock::create([
            'company_id' => $this->farm->company_id,
            'farm_id' => $this->farm->id,
            'house_id' => $house->id,
            'initial_population' => 2000,
            'current_population' => 2000,
            'entry_date' => now()->toDateString(),
            'age_weeks' => 0,
            'status' => 'active',
        ]);

        $this->deleteJson("/api/farms/{$this->farm->id}/houses/{$house->id}")
            ->assertStatus(409);

        $this->deleteJson("/api/farms/{$this->farm->id}")
            ->assertStatus(409);

        $this->assertDatabaseHas('houses', ['id' => $house->id]);
        $this->assertDatabaseHas('livestocks', ['id' => $livestock->id]);
    }

    public function test_company_admin_cannot_read_another_company_farm_houses(): void
    {
        $otherCompany = Company::factory()->create();
        $otherFarmId = DB::table('farms')->insertGetId([
            'company_id' => $otherCompany->id,
            'name' => 'Other Company Farm',
            'farm_code' => 'OTHER-01',
            'capacity' => null,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->getJson("/api/farms/{$otherFarmId}/houses")->assertNotFound();

        $this->postJson('/api/farms', [
            'company_id' => $otherCompany->id,
            'name' => 'Tenant Escape Farm',
            'farm_code' => 'ESC-01',
            'status' => 'active',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('company_id');
    }

    public function test_developer_can_create_a_farm_for_the_selected_company(): void
    {
        $developer = User::factory()->create();
        $developer->assignRole(Role::Developer->value);
        $company = Company::factory()->create();
        Sanctum::actingAs($developer);

        $this->postJson('/api/farms', [
            'name' => 'Missing Context Farm',
            'status' => 'active',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('company_id');

        $this->postJson('/api/farms', [
            'company_id' => $company->id,
            'name' => 'Selected Company Farm',
            'farm_code' => 'SC-01',
            'status' => 'active',
        ])->assertCreated()
            ->assertJsonPath('company_id', $company->id)
            ->assertJsonPath('farm_code', 'SC-01');
    }

    private function housePayload(): array
    {
        return [
            'name' => 'House A01',
            'code' => 'A01',
            'status' => 'active',
            'environment_type' => 'closed_house',
            'housing_system' => 'floor',
            'floor_type' => 'deep_litter',
            'house_function' => 'finisher',
            'chicken_type' => 'broiler',
            'length_m' => 120,
            'width_m' => 14,
            'side_height_m' => 3,
            'roof_type' => 'gable',
            'roof_ridge_height_m' => 5,
            'capacity' => 5000,
        ];
    }
}
