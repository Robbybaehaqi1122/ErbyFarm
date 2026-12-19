<?php

namespace Tests\Feature;

use App\Modules\Company\Models\Company;
use App\Modules\Farm\Models\Farm;
use App\Modules\Inventory\Models\Inventory;
use App\Modules\User\Database\Seeders\RoleSeeder;
use App\Modules\User\Enums\ModulePermission;
use App\Modules\User\Enums\Role;
use App\Modules\User\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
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
            'admin_phone' => '+62 812 3456 7890',
            'admin_address' => 'Jl. Peternakan No. 12',
            'admin_state' => 'Jawa Barat',
            'admin_zip_code' => '40123',
            'admin_country' => 'Indonesia',
            'admin_language' => 'Indonesian',
            'admin_timezone' => '(GMT+07:00) Jakarta',
            'admin_currency' => 'IDR',
        ]);

        $response->assertCreated()
            ->assertJsonPath('company.name', 'North Farm')
            ->assertJsonPath('admin.roles.0', Role::Admin->value)
            ->assertJsonPath('admin.organization', 'North Farm')
            ->assertJsonPath('admin.phone', '+62 812 3456 7890')
            ->assertJsonPath('admin.address', 'Jl. Peternakan No. 12')
            ->assertJsonPath('admin.state', 'Jawa Barat')
            ->assertJsonPath('admin.zip_code', '40123')
            ->assertJsonPath('admin.country', 'Indonesia')
            ->assertJsonPath('admin.language', 'Indonesian')
            ->assertJsonPath('admin.timezone', '(GMT+07:00) Jakarta')
            ->assertJsonPath('admin.currency', 'IDR');

        $companyId = $response->json('company.id');
        $this->assertDatabaseHas('users', [
            'email' => 'north-admin@example.com',
            'company_id' => $companyId,
        ]);
    }

    public function test_company_provisioning_keeps_admin_profile_fields_optional(): void
    {
        $developer = User::factory()->create();
        $developer->assignRole(Role::Developer->value);

        Sanctum::actingAs($developer);

        $this->postJson('/api/companies', [
            'name' => 'Basic Farm',
            'admin_name' => 'Basic Admin',
            'admin_email' => 'basic-admin@example.com',
            'admin_password' => 'secure-password',
            'admin_password_confirmation' => 'secure-password',
        ])->assertCreated()
            ->assertJsonPath('admin.phone', null)
            ->assertJsonPath('admin.address', null)
            ->assertJsonPath('admin.country', null);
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

    public function test_company_admin_can_manage_permissions_for_other_tenant_members_only(): void
    {
        $company = Company::query()->where('slug', 'erby-lintas-inovasi')->firstOrFail();
        $otherCompany = Company::factory()->create();

        $admin = User::factory()->create(['company_id' => $company->id]);
        $admin->assignRole(Role::Admin->value);

        $otherAdmin = User::factory()->create(['company_id' => $company->id]);
        $otherAdmin->assignRole(Role::Admin->value);

        $operator = User::factory()->create(['company_id' => $company->id]);
        $operator->assignRole(Role::Operator->value);

        $outsideUser = User::factory()->create(['company_id' => $otherCompany->id]);
        $outsideUser->assignRole(Role::Viewer->value);

        Sanctum::actingAs($admin);

        $this->getJson("/api/users/{$admin->id}/permissions")->assertNotFound();
        $this->putJson("/api/users/{$admin->id}/permissions", [
            'permissions' => [ModulePermission::FarmsView->value],
        ])->assertForbidden();

        $this->getJson("/api/users/{$otherAdmin->id}/permissions")
            ->assertOk()
            ->assertJsonPath('user.id', $otherAdmin->id);

        $this->putJson("/api/users/{$otherAdmin->id}/permissions", [
            'permissions' => [ModulePermission::FarmsView->value],
        ])->assertOk()
            ->assertJsonPath('user.permissions_configured', true);

        $this->putJson("/api/users/{$operator->id}/permissions", [
            'permissions' => [ModulePermission::FarmsView->value],
        ])->assertOk()
            ->assertJsonPath('user.permissions_configured', true);

        $this->getJson("/api/users/{$outsideUser->id}/permissions")->assertNotFound();
        $this->putJson("/api/users/{$outsideUser->id}/permissions", [
            'permissions' => [ModulePermission::FarmsView->value],
        ])->assertForbidden();
    }

    public function test_developer_can_configure_and_reset_per_user_module_access(): void
    {
        $company = Company::query()->where('slug', 'erby-lintas-inovasi')->firstOrFail();

        $developer = User::factory()->create();
        $developer->assignRole(Role::Developer->value);

        $operator = User::factory()->create(['company_id' => $company->id]);
        $operator->assignRole(Role::Operator->value);

        $farm = Farm::create([
            'company_id' => $company->id,
            'name' => 'Permission Test Farm',
            'capacity' => 100,
            'status' => 'active',
        ]);

        Sanctum::actingAs($developer);

        $this->putJson("/api/users/{$operator->id}/permissions", [
            'permissions' => [
                ModulePermission::FarmsView->value,
            ],
        ])->assertOk()
            ->assertJsonPath('user.permissions_configured', true)
            ->assertJsonPath('user.module_permissions.0', ModulePermission::FarmsView->value);

        $this->getJson("/api/users/{$operator->id}/permissions")
            ->assertOk()
            ->assertJsonPath('user.module_permissions.0', ModulePermission::FarmsView->value);

        $this->assertFalse($operator->fresh()->canAccessModule('farms', 'create'));
        $this->assertFalse(Gate::forUser($operator->fresh())->allows('create', Farm::class));

        Sanctum::actingAs($operator->fresh());
        $this->assertSame($operator->id, auth('sanctum')->id());

        $this->getJson('/api/auth/me')->assertJsonPath('user.id', $operator->id);
        $this->getJson('/api/farms')->assertOk();
        $this->postJson('/api/farms', [
            'name' => 'Restricted Farm',
            'capacity' => 100,
            'status' => 'active',
        ])->assertForbidden();
        $this->patchJson("/api/farms/{$farm->id}", ['notes' => 'No edit'])
            ->assertForbidden();
        $this->deleteJson("/api/farms/{$farm->id}")->assertForbidden();

        Sanctum::actingAs($developer);

        $this->deleteJson("/api/users/{$operator->id}/permissions")
            ->assertOk()
            ->assertJsonPath('user.permissions_configured', false)
            ->assertJsonPath('user.module_permissions', []);

        Sanctum::actingAs($operator->fresh());

        $this->postJson('/api/farms', [
            'name' => 'Default Access Farm',
            'capacity' => 100,
            'status' => 'active',
        ])->assertCreated();
        $this->deleteJson("/api/farms/{$farm->id}")->assertForbidden();

        Sanctum::actingAs($developer);

        $this->putJson("/api/users/{$operator->id}/permissions", [
            'permissions' => [
                ModulePermission::FarmsView->value,
                ModulePermission::FarmsUpdate->value,
                ModulePermission::FarmsDelete->value,
            ],
        ])->assertOk();

        Sanctum::actingAs($operator->fresh());

        $this->patchJson("/api/farms/{$farm->id}", ['notes' => 'Updated by custom access'])
            ->assertOk()
            ->assertJsonPath('notes', 'Updated by custom access');
        $this->deleteJson("/api/farms/{$farm->id}")->assertOk();
        $this->postJson('/api/farms', [
            'name' => 'Create Not Granted',
            'capacity' => 100,
            'status' => 'active',
        ])->assertForbidden();

        $this->putJson("/api/users/{$operator->id}/permissions", [
            'permissions' => [],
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
