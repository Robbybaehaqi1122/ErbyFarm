<?php

namespace Tests\Feature;

use App\Modules\Company\Models\Company;
use App\Modules\Farm\Models\Farm;
use App\Modules\Inventory\Models\Inventory;
use App\Modules\User\Database\Seeders\RoleSeeder;
use App\Modules\User\Enums\Role;
use App\Modules\User\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TenancyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->withHeader('Origin', 'http://localhost');
    }

    public function test_developer_can_provision_a_company_with_its_first_admin(): void
    {
        $developer = User::factory()->create();
        $developer->assignRole(Role::Developer->value);

        Sanctum::actingAs($developer);

        $response = $this->postJson('/api/companies', [
            'name' => 'North Farm',
            'admin_name' => 'North Admin',
            'admin_email' => 'north-admin@example.com',
            'admin_password' => 'secure-password',
            'admin_password_confirmation' => 'secure-password',
        ]);

        $response->assertCreated()
            ->assertJsonPath('company.name', 'North Farm')
            ->assertJsonPath('admin.roles.0', Role::Admin->value);

        $companyId = $response->json('company.id');
        $this->assertDatabaseHas('users', [
            'email' => 'north-admin@example.com',
            'company_id' => $companyId,
        ]);
    }

    public function test_company_admin_can_only_manage_users_in_their_company(): void
    {
        $company = Company::query()->where('slug', 'erby-lintas-inovasi')->firstOrFail();
        $otherCompany = Company::factory()->create();

        $admin = User::factory()->create(['company_id' => $company->id]);
        $admin->assignRole(Role::Admin->value);

        $otherUser = User::factory()->create(['company_id' => $otherCompany->id]);
        $otherUser->assignRole(Role::Viewer->value);

        Sanctum::actingAs($admin);

        $this->getJson('/api/users')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $admin->id);

        $this->postJson('/api/users', [
            'name' => 'Company Staff',
            'email' => 'company-staff@example.com',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'role' => Role::Viewer->value,
        ])->assertCreated()
            ->assertJsonPath('user.company_id', $company->id);

        $this->postJson('/api/users', [
            'name' => 'Cross Company Staff',
            'email' => 'cross-company@example.com',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'role' => Role::Viewer->value,
            'company_id' => $otherCompany->id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('company_id');

        $this->patchJson("/api/users/{$otherUser->id}/password", [
            'password' => 'another-password',
            'password_confirmation' => 'another-password',
        ])->assertForbidden();
    }

    public function test_operational_lists_and_summaries_are_company_scoped(): void
    {
        $company = Company::query()->where('slug', 'erby-lintas-inovasi')->firstOrFail();
        $otherCompany = Company::factory()->create();

        $admin = User::factory()->create(['company_id' => $company->id]);
        $admin->assignRole(Role::Admin->value);

        $ownFarm = Farm::create([
            'company_id' => $company->id,
            'name' => 'Own Farm',
            'capacity' => 100,
            'status' => 'active',
        ]);
        $otherFarm = Farm::create([
            'company_id' => $otherCompany->id,
            'name' => 'Other Farm',
            'capacity' => 100,
            'status' => 'active',
            'notes' => 'tenant-leak-check',
        ]);

        Inventory::create([
            'company_id' => $company->id,
            'item_name' => 'Own Feed',
            'category' => 'pakan',
            'stock_quantity' => 10,
            'unit' => 'kg',
            'minimum_stock' => 2,
        ]);
        Inventory::create([
            'company_id' => $otherCompany->id,
            'item_name' => 'Other Feed',
            'category' => 'pakan',
            'stock_quantity' => 20,
            'unit' => 'kg',
            'minimum_stock' => 2,
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/farms?search=tenant-leak-check')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/farms')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownFarm->id);

        $this->getJson("/api/farms/{$otherFarm->id}")
            ->assertNotFound();

        $this->getJson('/api/inventories')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('summary.total_items', 1);

        $this->postJson('/api/livestocks', [
            'farm_id' => $otherFarm->id,
            'initial_population' => 100,
            'entry_date' => now()->toDateString(),
            'status' => 'active',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('farm_id');
    }
}
