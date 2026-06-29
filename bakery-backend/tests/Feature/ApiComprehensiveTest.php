<?php

namespace Tests\Feature;

use App\Models\Cake;
use App\Models\Composition;
use App\Models\Material;
use App\Models\Order;
use App\Models\Supplier;
use App\Models\Supply;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiComprehensiveTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $admin;

    private User $cashier;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test users with different roles
        $this->superAdmin = User::create([
            'name' => 'Super Admin User',
            'email' => 'superadmin@test.com',
            'password' => bcrypt('password123'),
        ]);
        $this->superAdmin->assignRole('super_admin');

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => bcrypt('password123'),
        ]);
        $this->admin->assignRole('admin');

        $this->cashier = User::create([
            'name' => 'Cashier User',
            'email' => 'cashier@test.com',
            'password' => bcrypt('password123'),
        ]);
        $this->cashier->assignRole('cashier');
    }

    // ============ AUTHENTICATION TESTS ============

    public function test_login_with_valid_credentials()
    {
        $response = $this->postJson('/api/login', [
            'email' => 'superadmin@test.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'user' => [
                    'id',
                    'name',
                    'email',
                    'roles',
                ],
                'token',
            ])
            ->assertJson([
                'message' => 'Welcome back!',
                'user' => [
                    'name' => 'Super Admin User',
                    'email' => 'superadmin@test.com',
                ],
            ]);
    }

    public function test_login_with_invalid_email()
    {
        $response = $this->postJson('/api/login', [
            'email' => 'nonexistent@test.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_login_with_wrong_password()
    {
        $response = $this->postJson('/api/login', [
            'email' => 'superadmin@test.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_login_with_missing_credentials()
    {
        $response = $this->postJson('/api/login', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_logout_with_valid_token()
    {
        Sanctum::actingAs($this->superAdmin);

        $response = $this->postJson('/api/logout');

        $response->assertStatus(200)
            ->assertJson(['message' => 'You have been logged out.']);
    }

    public function test_logout_without_token()
    {
        $response = $this->postJson('/api/logout');

        $response->assertStatus(401);
    }

    // ============ CAKE TESTS ============

    public function test_get_all_cakes()
    {
        Cake::factory()->count(3)->create();

        $response = $this->getJson('/api/cakes');

        $response->assertStatus(200)
            ->assertJsonCount(3);
    }

    public function test_get_cake_by_id_success()
    {
        $cake = Cake::create([
            'cake_name' => 'Chocolate Cake',
            'cake_price' => 50000,
            'stock' => 10,
            'unit' => 'piece',
            'best_before' => now()->addDays(5)->toDateString(),
            'cake_flavour' => 'Chocolate',
        ]);

        $response = $this->getJson("/api/cakes/{$cake->id}");

        $response->assertStatus(200)
            ->assertJson([
                'id' => $cake->id,
                'cake_name' => 'Chocolate Cake',
                'cake_price' => 50000,
            ]);
    }

    public function test_get_cake_by_id_not_found()
    {
        $response = $this->getJson('/api/cakes/99999');

        $response->assertStatus(404)
            ->assertJson(['message' => 'Cake not found']);
    }

    public function test_create_single_cake_success()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->postJson('/api/cakes', [
            [
                'cake_name' => 'Vanilla Cake',
                'cake_price' => 45000,
                'unit' => 'piece',
                'best_before' => now()->addDays(7)->toDateString(),
                'cake_flavour' => 'Vanilla',
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('summary.success_count', 1)
            ->assertJsonPath('summary.error_count', 0)
            ->assertJsonCount(1, 'created');

        $this->assertDatabaseHas('cakes', [
            'cake_name' => 'Vanilla Cake',
            'cake_price' => 45000,
        ]);
    }

    public function test_create_multiple_cakes_success()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->postJson('/api/cakes', [
            [
                'cake_name' => 'Chocolate Cake',
                'cake_price' => 50000,
                'unit' => 'piece',
                'best_before' => now()->addDays(5)->toDateString(),
            ],
            [
                'cake_name' => 'Strawberry Cake',
                'cake_price' => 55000,
                'unit' => 'piece',
                'best_before' => now()->addDays(7)->toDateString(),
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('summary.success_count', 2)
            ->assertJsonPath('summary.error_count', 0)
            ->assertJsonCount(2, 'created');
    }

    public function test_create_cakes_with_partial_errors()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->postJson('/api/cakes', [
            [
                'cake_name' => 'Valid Cake',
                'cake_price' => 50000,
                'unit' => 'piece',
                'best_before' => now()->addDays(5)->toDateString(),
            ],
            [
                'cake_name' => 'Invalid Cake',
                'cake_price' => -10000, // Invalid: negative price
                'unit' => 'piece',
                'best_before' => now()->addDays(5)->toDateString(),
            ],
        ]);

        $response->assertStatus(207)
            ->assertJsonPath('summary.success_count', 1)
            ->assertJsonPath('summary.error_count', 1)
            ->assertJsonCount(1, 'created')
            ->assertJsonCount(1, 'errors');
    }

    public function test_create_cake_with_invalid_unit()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->postJson('/api/cakes', [
            [
                'cake_name' => 'Cake',
                'cake_price' => 50000,
                'unit' => 'invalid_unit',
                'best_before' => now()->addDays(5)->toDateString(),
            ],
        ]);

        $response->assertStatus(207)
            ->assertJsonPath('summary.error_count', 1);
    }

    public function test_create_cake_with_past_best_before()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->postJson('/api/cakes', [
            [
                'cake_name' => 'Cake',
                'cake_price' => 50000,
                'unit' => 'piece',
                'best_before' => now()->subDays(1)->toDateString(),
            ],
        ]);

        $response->assertStatus(207)
            ->assertJsonPath('summary.error_count', 1);
    }

    public function test_create_cake_empty_request()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->postJson('/api/cakes', []);

        $response->assertStatus(422)
            ->assertJson(['message' => 'Request cannot be empty, minimum 1 data cake.']);
    }

    public function test_create_cake_without_authorization()
    {
        $response = $this->postJson('/api/cakes', [
            [
                'cake_name' => 'Cake',
                'cake_price' => 50000,
                'unit' => 'piece',
                'best_before' => now()->addDays(5)->toDateString(),
            ],
        ]);

        $response->assertStatus(401);
    }

    public function test_update_cake_success()
    {
        Sanctum::actingAs($this->admin);

        $cake = Cake::create([
            'cake_name' => 'Original Cake',
            'cake_price' => 50000,
            'stock' => 10,
            'unit' => 'piece',
            'best_before' => now()->addDays(5)->toDateString(),
        ]);

        $response = $this->putJson("/api/cakes/{$cake->id}", [
            'cake_name' => 'Updated Cake',
            'cake_price' => 55000,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'id' => $cake->id,
                'cake_name' => 'Updated Cake',
                'cake_price' => 55000,
            ]);
    }

    public function test_update_cake_not_found()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->putJson('/api/cakes/99999', [
            'cake_name' => 'Updated Cake',
        ]);

        $response->assertStatus(404)
            ->assertJson(['message' => 'Cake not found']);
    }

    public function test_update_cake_with_invalid_data()
    {
        Sanctum::actingAs($this->admin);

        $cake = Cake::create([
            'cake_name' => 'Cake',
            'cake_price' => 50000,
            'stock' => 10,
            'unit' => 'piece',
            'best_before' => now()->addDays(5)->toDateString(),
        ]);

        $response = $this->putJson("/api/cakes/{$cake->id}", [
            'cake_price' => -5000,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('cake_price');
    }

    public function test_delete_cake_success()
    {
        Sanctum::actingAs($this->admin);

        $cake = Cake::create([
            'cake_name' => 'Cake',
            'cake_price' => 50000,
            'stock' => 10,
            'unit' => 'piece',
            'best_before' => now()->addDays(5)->toDateString(),
        ]);

        $response = $this->deleteJson('/api/cakes', [
            'ids' => [$cake->id],
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('summary.success_count', 1)
            ->assertJsonPath('summary.error_count', 0);

        $this->assertSoftDeleted('cakes', ['id' => $cake->id]);
    }

    public function test_delete_multiple_cakes()
    {
        Sanctum::actingAs($this->admin);

        $cakes = Cake::factory()->count(3)->create();
        $ids = $cakes->pluck('id')->toArray();

        $response = $this->deleteJson('/api/cakes', [
            'ids' => $ids,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('summary.success_count', 3);
    }

    public function test_delete_cake_with_partial_not_found()
    {
        Sanctum::actingAs($this->admin);

        $cake = Cake::create([
            'cake_name' => 'Cake',
            'cake_price' => 50000,
            'stock' => 10,
            'unit' => 'piece',
            'best_before' => now()->addDays(5)->toDateString(),
        ]);

        $response = $this->deleteJson('/api/cakes', [
            'ids' => [$cake->id, 99999],
        ]);

        $response->assertStatus(207)
            ->assertJsonPath('summary.success_count', 1)
            ->assertJsonPath('summary.error_count', 1);
    }

    public function test_delete_cake_without_ids()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->deleteJson('/api/cakes', [
            'ids' => [],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('ids');
    }

    // ============ MATERIAL TESTS ============

    public function test_get_all_materials()
    {
        Material::factory()->count(3)->create();

        $response = $this->getJson('/api/materials');

        $response->assertStatus(200)
            ->assertJsonCount(3);
    }

    public function test_get_material_by_id_success()
    {
        $material = Material::create([
            'material_name' => 'Flour',
            'material_price' => 15000,
            'unit' => 'kg',
            'material_type' => 'dry',
        ]);

        $response = $this->getJson("/api/materials/{$material->id}");

        $response->assertStatus(200)
            ->assertJson([
                'id' => $material->id,
                'material_name' => 'Flour',
                'material_price' => 15000,
            ]);
    }

    public function test_get_material_by_id_not_found()
    {
        $response = $this->getJson('/api/materials/99999');

        $response->assertStatus(404)
            ->assertJson(['message' => 'Material not found']);
    }

    public function test_create_single_material_success()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->postJson('/api/materials', [
            [
                'material_name' => 'Sugar',
                'material_price' => 20000,
                'unit' => 'kg',
                'material_type' => 'dry',
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('summary.success_count', 1)
            ->assertJsonPath('summary.error_count', 0);

        $this->assertDatabaseHas('materials', [
            'material_name' => 'Sugar',
            'material_price' => 20000,
        ]);
    }

    public function test_create_material_with_invalid_type()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->postJson('/api/materials', [
            [
                'material_name' => 'Material',
                'material_price' => 20000,
                'unit' => 'kg',
                'material_type' => 'invalid_type',
            ],
        ]);

        $response->assertStatus(207)
            ->assertJsonPath('summary.error_count', 1);
    }

    public function test_create_material_empty_request()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->postJson('/api/materials', []);

        $response->assertStatus(422)
            ->assertJson(['message' => 'Request cannot be empty, minimum 1 data material.']);
    }

    public function test_update_material_success()
    {
        Sanctum::actingAs($this->admin);

        $material = Material::create([
            'material_name' => 'Butter',
            'material_price' => 50000,
            'unit' => 'kg',
            'material_type' => 'wet',
        ]);

        $response = $this->putJson("/api/materials/{$material->id}", [
            'material_name' => 'Premium Butter',
            'material_price' => 60000,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'material_name' => 'Premium Butter',
                'material_price' => 60000,
            ]);
    }

    public function test_delete_material_success()
    {
        Sanctum::actingAs($this->admin);

        $material = Material::create([
            'material_name' => 'Eggs',
            'material_price' => 30000,
            'unit' => 'dozen',
            'material_type' => 'wet',
        ]);

        $response = $this->deleteJson('/api/materials', [
            'ids' => [$material->id],
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('summary.success_count', 1);
    }

    // ============ SUPPLIER TESTS ============

    public function test_get_all_suppliers()
    {
        Supplier::factory()->count(2)->create();

        $response = $this->getJson('/api/suppliers');

        $response->assertStatus(200)
            ->assertJsonCount(2);
    }

    public function test_get_supplier_by_id_success()
    {
        $supplier = Supplier::create([
            'supplier_name' => 'Best Supplier',
            'supplier_address' => 'Jl. Main Street 123',
            'supplier_phone' => '08123456789',
        ]);

        $response = $this->getJson("/api/suppliers/{$supplier->id}");

        $response->assertStatus(200)
            ->assertJson([
                'id' => $supplier->id,
                'supplier_name' => 'Best Supplier',
            ]);
    }

    public function test_get_supplier_not_found()
    {
        $response = $this->getJson('/api/suppliers/99999');

        $response->assertStatus(404)
            ->assertJson(['message' => 'Supplier not found']);
    }

    public function test_create_supplier_success()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->postJson('/api/suppliers', [
            [
                'supplier_name' => 'Quality Supplier',
                'supplier_address' => 'Jl. Trade Street 456',
                'supplier_phone' => '08987654321',
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('summary.success_count', 1);

        $this->assertDatabaseHas('suppliers', [
            'supplier_name' => 'Quality Supplier',
        ]);
    }

    public function test_create_supplier_with_missing_fields()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->postJson('/api/suppliers', [
            [
                'supplier_name' => 'Incomplete Supplier',
                // Missing supplier_address and supplier_phone
            ],
        ]);

        $response->assertStatus(207)
            ->assertJsonPath('summary.error_count', 1);
    }

    public function test_create_supplier_empty_request()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->postJson('/api/suppliers', []);

        $response->assertStatus(422)
            ->assertJson(['message' => 'Request cannot be empty, minimum 1 data supplier.']);
    }

    public function test_update_supplier_success()
    {
        Sanctum::actingAs($this->admin);

        $supplier = Supplier::create([
            'supplier_name' => 'Old Supplier',
            'supplier_address' => 'Old Address',
            'supplier_phone' => '08111111111',
        ]);

        $response = $this->putJson("/api/suppliers/{$supplier->id}", [
            'supplier_name' => 'New Supplier',
            'supplier_address' => 'New Address',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'supplier_name' => 'New Supplier',
                'supplier_address' => 'New Address',
            ]);
    }

    public function test_delete_supplier_success()
    {
        Sanctum::actingAs($this->admin);

        $supplier = Supplier::create([
            'supplier_name' => 'To Delete',
            'supplier_address' => 'Address',
            'supplier_phone' => '08222222222',
        ]);

        $response = $this->deleteJson('/api/suppliers', [
            'ids' => [$supplier->id],
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('summary.success_count', 1);
    }

    // ============ COMPOSITION TESTS ============

    public function test_get_all_compositions()
    {
        $cake = Cake::create([
            'cake_name' => 'Cake',
            'cake_price' => 50000,
            'stock' => 10,
            'unit' => 'piece',
            'best_before' => now()->addDays(5)->toDateString(),
        ]);

        $material = Material::create([
            'material_name' => 'Flour',
            'material_price' => 15000,
            'unit' => 'kg',
            'material_type' => 'dry',
        ]);

        Composition::create([
            'cake_id' => $cake->id,
            'material_id' => $material->id,
            'quantity' => 2,
        ]);

        $response = $this->getJson('/api/compositions');

        $response->assertStatus(200)
            ->assertJsonCount(1);
    }

    public function test_get_composition_by_id_success()
    {
        $cake = Cake::create([
            'cake_name' => 'Cake',
            'cake_price' => 50000,
            'stock' => 10,
            'unit' => 'piece',
            'best_before' => now()->addDays(5)->toDateString(),
        ]);

        $material = Material::create([
            'material_name' => 'Flour',
            'material_price' => 15000,
            'unit' => 'kg',
            'material_type' => 'dry',
        ]);

        $composition = Composition::create([
            'cake_id' => $cake->id,
            'material_id' => $material->id,
            'quantity' => 2,
        ]);

        $response = $this->getJson("/api/compositions/{$composition->id}");

        $response->assertStatus(200)
            ->assertJson([
                'id' => $composition->id,
                'quantity' => 2,
            ]);
    }

    public function test_get_composition_not_found()
    {
        $response = $this->getJson('/api/compositions/99999');

        $response->assertStatus(404);
    }

    public function test_create_composition_success()
    {
        Sanctum::actingAs($this->admin);

        $cake = Cake::create([
            'cake_name' => 'Cake',
            'cake_price' => 50000,
            'stock' => 10,
            'unit' => 'piece',
            'best_before' => now()->addDays(5)->toDateString(),
        ]);

        $material = Material::create([
            'material_name' => 'Sugar',
            'material_price' => 20000,
            'unit' => 'kg',
            'material_type' => 'dry',
        ]);

        $response = $this->postJson('/api/compositions', [
            [
                'cake_id' => $cake->id,
                'material_id' => $material->id,
                'quantity' => 3,
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('summary.success_count', 1);

        $this->assertDatabaseHas('compositions', [
            'cake_id' => $cake->id,
            'material_id' => $material->id,
            'quantity' => 3,
        ]);
    }

    public function test_create_composition_with_invalid_cake_id()
    {
        Sanctum::actingAs($this->admin);

        $material = Material::create([
            'material_name' => 'Material',
            'material_price' => 20000,
            'unit' => 'kg',
            'material_type' => 'dry',
        ]);

        $response = $this->postJson('/api/compositions', [
            [
                'cake_id' => 99999,
                'material_id' => $material->id,
                'quantity' => 3,
            ],
        ]);

        $response->assertStatus(207)
            ->assertJsonPath('summary.error_count', 1);
    }

    public function test_create_composition_empty_request()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->postJson('/api/compositions', []);

        $response->assertStatus(422)
            ->assertJson(['message' => 'Request cannot be empty, minimum 1 data composition.']);
    }

    public function test_update_composition_success()
    {
        Sanctum::actingAs($this->admin);

        $cake = Cake::create([
            'cake_name' => 'Cake',
            'cake_price' => 50000,
            'stock' => 10,
            'unit' => 'piece',
            'best_before' => now()->addDays(5)->toDateString(),
        ]);

        $material = Material::create([
            'material_name' => 'Material',
            'material_price' => 20000,
            'unit' => 'kg',
            'material_type' => 'dry',
        ]);

        $composition = Composition::create([
            'cake_id' => $cake->id,
            'material_id' => $material->id,
            'quantity' => 2,
        ]);

        $response = $this->putJson("/api/compositions/{$composition->id}", [
            'quantity' => 5,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'quantity' => 5,
            ]);
    }

    public function test_delete_composition_success()
    {
        Sanctum::actingAs($this->admin);

        $cake = Cake::create([
            'cake_name' => 'Cake',
            'cake_price' => 50000,
            'stock' => 10,
            'unit' => 'piece',
            'best_before' => now()->addDays(5)->toDateString(),
        ]);

        $material = Material::create([
            'material_name' => 'Material',
            'material_price' => 20000,
            'unit' => 'kg',
            'material_type' => 'dry',
        ]);

        $composition = Composition::create([
            'cake_id' => $cake->id,
            'material_id' => $material->id,
            'quantity' => 2,
        ]);

        $response = $this->deleteJson('/api/compositions', [
            'ids' => [$composition->id],
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('summary.success_count', 1);
    }

    // ============ USER TESTS ============

    public function test_get_all_users_as_super_admin()
    {
        Sanctum::actingAs($this->superAdmin);

        $response = $this->getJson('/api/users');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data',
                'links',
                'meta',
            ]);
    }

    public function test_get_all_users_as_admin()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->getJson('/api/users');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data',
                'links',
                'meta',
            ]);
    }

    public function test_get_all_users_as_cashier_forbidden()
    {
        Sanctum::actingAs($this->cashier);

        $response = $this->getJson('/api/users');

        $response->assertStatus(403);
    }

    public function test_get_user_by_id_success()
    {
        Sanctum::actingAs($this->superAdmin);

        $response = $this->getJson("/api/users/{$this->admin->id}");

        $response->assertStatus(200)
            ->assertJson([
                'id' => $this->admin->id,
                'name' => 'Admin User',
                'email' => 'admin@test.com',
            ]);
    }

    public function test_get_user_by_id_not_found()
    {
        Sanctum::actingAs($this->superAdmin);

        $response = $this->getJson('/api/users/99999');

        $response->assertStatus(404);
    }

    public function test_create_user_as_super_admin_success()
    {
        Sanctum::actingAs($this->superAdmin);

        $response = $this->postJson('/api/users', [
            'name' => 'New Admin',
            'email' => 'newadmin@test.com',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'name' => 'New Admin',
                'email' => 'newadmin@test.com',
            ]);

        $this->assertDatabaseHas('users', [
            'name' => 'New Admin',
            'email' => 'newadmin@test.com',
        ]);
    }

    public function test_create_user_as_admin_can_only_create_cashier()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->postJson('/api/users', [
            'name' => 'New User',
            'email' => 'newuser@test.com',
            'password' => 'password123',
            'role' => 'cashier',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'name' => 'New User',
            ]);

        // Test admin cannot create another admin
        $response = $this->postJson('/api/users', [
            'name' => 'Another Admin',
            'email' => 'anotheradmin@test.com',
            'password' => 'password123',
            'role' => 'admin',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('role');
    }

    public function test_create_user_with_duplicate_email()
    {
        Sanctum::actingAs($this->superAdmin);

        $response = $this->postJson('/api/users', [
            'name' => 'Duplicate',
            'email' => 'superadmin@test.com',
            'password' => 'password123',
            'role' => 'cashier',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_create_user_with_short_password()
    {
        Sanctum::actingAs($this->superAdmin);

        $response = $this->postJson('/api/users', [
            'name' => 'User',
            'email' => 'user@test.com',
            'password' => 'short',
            'role' => 'cashier',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_create_user_with_invalid_email()
    {
        Sanctum::actingAs($this->superAdmin);

        $response = $this->postJson('/api/users', [
            'name' => 'User',
            'email' => 'not-an-email',
            'password' => 'password123',
            'role' => 'cashier',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_create_user_without_authorization()
    {
        $response = $this->postJson('/api/users', [
            'name' => 'User',
            'email' => 'user@test.com',
            'password' => 'password123',
            'role' => 'cashier',
        ]);

        $response->assertStatus(401);
    }

    public function test_update_user_success()
    {
        Sanctum::actingAs($this->superAdmin);

        $response = $this->putJson("/api/users/{$this->cashier->id}", [
            'name' => 'Updated Cashier',
            'email' => 'updated_cashier@test.com',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'name' => 'Updated Cashier',
                'email' => 'updated_cashier@test.com',
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $this->cashier->id,
            'name' => 'Updated Cashier',
        ]);
    }

    public function test_update_user_password()
    {
        Sanctum::actingAs($this->superAdmin);

        $response = $this->putJson("/api/users/{$this->cashier->id}", [
            'password' => 'newpassword123',
        ]);

        $response->assertStatus(200);

        $this->assertTrue(
            Hash::check(
                'newpassword123',
                $this->cashier->fresh()->password
            )
        );
    }

    public function test_update_user_without_authorization()
    {
        Sanctum::actingAs($this->cashier);

        $response = $this->putJson("/api/users/{$this->admin->id}", [
            'name' => 'Hacked',
        ]);

        $response->assertStatus(403);
    }

    public function test_update_user_role_as_super_admin()
    {
        Sanctum::actingAs($this->superAdmin);

        $response = $this->putJson("/api/users/{$this->cashier->id}/role", [
            'role' => 'admin',
        ]);

        $response->assertStatus(200);

        $this->cashier->refresh();
        $this->assertTrue($this->cashier->hasRole('admin'));
    }

    public function test_update_user_role_as_admin_forbidden()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->putJson("/api/users/{$this->cashier->id}/role", [
            'role' => 'admin',
        ]);

        $response->assertStatus(403);
    }

    public function test_delete_user_success()
    {
        Sanctum::actingAs($this->superAdmin);

        $userToDelete = User::create([
            'name' => 'To Delete',
            'email' => 'todelete@test.com',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->deleteJson('/api/users', [
            'ids' => [$userToDelete->id],
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('summary.success_count', 1);

        $this->assertDatabaseMissing('users', ['id' => $userToDelete->id]);
    }

    public function test_delete_user_without_authorization()
    {
        Sanctum::actingAs($this->admin);

        $response = $this->deleteJson('/api/users', [
            'ids' => [$this->cashier->id],
        ]);

        $response->assertStatus(403);
    }

    // ============ ORDER TESTS ============

    public function test_get_all_orders()
    {
        $cake = Cake::create([
            'cake_name' => 'Cake',
            'cake_price' => 50000,
            'stock' => 100,
            'unit' => 'piece',
            'best_before' => now()->addDays(5)->toDateString(),
        ]);

        Order::create([
            'user_id' => $this->cashier->id,
            'order_date' => now()->toDateString(),
            'order_status' => 'pending',
        ]);

        $response = $this->getJson('/api/orders');

        $response->assertStatus(200)
            ->assertJsonCount(1);
    }

    public function test_get_order_by_id_success()
    {
        $cake = Cake::create([
            'cake_name' => 'Cake',
            'cake_price' => 50000,
            'stock' => 100,
            'unit' => 'piece',
            'best_before' => now()->addDays(5)->toDateString(),
        ]);

        $order = Order::create([
            'user_id' => $this->cashier->id,
            'order_date' => now()->toDateString(),
            'order_status' => 'pending',
        ]);

        $response = $this->getJson("/api/orders/{$order->id}");

        $response->assertStatus(200)
            ->assertJson([
                'id' => $order->id,
                'order_status' => 'pending',
            ]);
    }

    public function test_get_order_not_found()
    {
        $response = $this->getJson('/api/orders/99999');

        $response->assertStatus(404)
            ->assertJson(['message' => 'Order not found']);
    }

    public function test_create_order_as_cashier()
    {
        Sanctum::actingAs($this->cashier);

        $cake = Cake::create([
            'cake_name' => 'Cake',
            'cake_price' => 50000,
            'stock' => 100,
            'unit' => 'piece',
            'best_before' => now()->addDays(5)->toDateString(),
        ]);

        $response = $this->postJson('/api/orders', [
            'user_id' => $this->cashier->id,
            'order_date' => now()->toDateString(),
            'order_status' => 'pending',
            'items' => [
                [
                    'cake_id' => $cake->id,
                    'cake_price' => 50000,
                    'quantity' => 5,
                ],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'id',
                'order_status',
                'detailOrders',
            ]);

        $this->assertDatabaseHas('orders', [
            'user_id' => $this->cashier->id,
            'order_status' => 'pending',
        ]);
    }

    public function test_create_order_with_invalid_user_id()
    {
        Sanctum::actingAs($this->cashier);

        $cake = Cake::create([
            'cake_name' => 'Cake',
            'cake_price' => 50000,
            'stock' => 100,
            'unit' => 'piece',
            'best_before' => now()->addDays(5)->toDateString(),
        ]);

        $response = $this->postJson('/api/orders', [
            'user_id' => 99999,
            'order_date' => now()->toDateString(),
            'order_status' => 'pending',
            'items' => [
                [
                    'cake_id' => $cake->id,
                    'cake_price' => 50000,
                    'quantity' => 5,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('user_id');
    }

    public function test_create_order_with_invalid_cake_id()
    {
        Sanctum::actingAs($this->cashier);

        $response = $this->postJson('/api/orders', [
            'user_id' => $this->cashier->id,
            'order_date' => now()->toDateString(),
            'order_status' => 'pending',
            'items' => [
                [
                    'cake_id' => 99999,
                    'cake_price' => 50000,
                    'quantity' => 5,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('items.0.cake_id');
    }

    public function test_create_order_with_invalid_status()
    {
        Sanctum::actingAs($this->cashier);

        $cake = Cake::create([
            'cake_name' => 'Cake',
            'cake_price' => 50000,
            'stock' => 100,
            'unit' => 'piece',
            'best_before' => now()->addDays(5)->toDateString(),
        ]);

        $response = $this->postJson('/api/orders', [
            'user_id' => $this->cashier->id,
            'order_date' => now()->toDateString(),
            'order_status' => 'invalid_status',
            'items' => [
                [
                    'cake_id' => $cake->id,
                    'cake_price' => 50000,
                    'quantity' => 5,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('order_status');
    }

    public function test_create_order_without_items()
    {
        Sanctum::actingAs($this->cashier);

        $response = $this->postJson('/api/orders', [
            'user_id' => $this->cashier->id,
            'order_date' => now()->toDateString(),
            'order_status' => 'pending',
            'items' => [],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('items');
    }

    public function test_create_order_with_negative_quantity()
    {
        Sanctum::actingAs($this->cashier);

        $cake = Cake::create([
            'cake_name' => 'Cake',
            'cake_price' => 50000,
            'stock' => 100,
            'unit' => 'piece',
            'best_before' => now()->addDays(5)->toDateString(),
        ]);

        $response = $this->postJson('/api/orders', [
            'user_id' => $this->cashier->id,
            'order_date' => now()->toDateString(),
            'order_status' => 'pending',
            'items' => [
                [
                    'cake_id' => $cake->id,
                    'cake_price' => 50000,
                    'quantity' => -5,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('items.0.quantity');
    }

    public function test_create_order_without_authorization()
    {
        $cake = Cake::create([
            'cake_name' => 'Cake',
            'cake_price' => 50000,
            'stock' => 100,
            'unit' => 'piece',
            'best_before' => now()->addDays(5)->toDateString(),
        ]);

        $response = $this->postJson('/api/orders', [
            'user_id' => $this->cashier->id,
            'order_date' => now()->toDateString(),
            'order_status' => 'pending',
            'items' => [
                [
                    'cake_id' => $cake->id,
                    'cake_price' => 50000,
                    'quantity' => 5,
                ],
            ],
        ]);

        $response->assertStatus(401);
    }

    public function test_update_order_success()
    {
        Sanctum::actingAs($this->cashier);

        $cake = Cake::create([
            'cake_name' => 'Cake',
            'cake_price' => 50000,
            'stock' => 100,
            'unit' => 'piece',
            'best_before' => now()->addDays(5)->toDateString(),
        ]);

        $order = Order::create([
            'user_id' => $this->cashier->id,
            'order_date' => now()->toDateString(),
            'order_status' => 'pending',
        ]);

        $response = $this->putJson("/api/orders/{$order->id}", [
            'order_status' => 'completed',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'order_status' => 'completed',
            ]);
    }

    public function test_update_order_not_found()
    {
        Sanctum::actingAs($this->cashier);

        $response = $this->putJson('/api/orders/99999', [
            'order_status' => 'completed',
        ]);

        $response->assertStatus(404)
            ->assertJson(['message' => 'Order not found']);
    }

    // ============ SUPPLY TESTS ============

    public function test_get_all_supplies()
    {
        Sanctum::actingAs($this->cashier);

        $supplier = Supplier::create([
            'supplier_name' => 'Supplier',
            'supplier_address' => 'Address',
            'supplier_phone' => '08123456789',
        ]);

        $material = Material::create([
            'material_name' => 'Material',
            'material_price' => 20000,
            'unit' => 'kg',
            'material_type' => 'dry',
        ]);

        Supply::create([
            'user_id' => $this->cashier->id,
            'supplier_id' => $supplier->id,
            'supply_date' => now()->toDateString(),
        ]);

        $response = $this->getJson('/api/supplies');

        $response->assertStatus(200)
            ->assertJsonCount(1);
    }

    public function test_create_supply_success()
    {
        Sanctum::actingAs($this->cashier);

        $supplier = Supplier::create([
            'supplier_name' => 'Supplier',
            'supplier_address' => 'Address',
            'supplier_phone' => '08123456789',
        ]);

        $material = Material::create([
            'material_name' => 'Material',
            'material_price' => 20000,
            'unit' => 'kg',
            'material_type' => 'dry',
        ]);

        $response = $this->postJson('/api/supplies', [
            'supplier_id' => $supplier->id,
            'supply_date' => now()->toDateString(),
            'items' => [
                [
                    'material_id' => $material->id,
                    'material_price' => 20000,
                    'quantity' => 10,
                ],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'id',
                'user_id',
                'supplier_id',
            ]);

        $this->assertDatabaseHas('supplies', [
            'supplier_id' => $supplier->id,
            'user_id' => $this->cashier->id,
        ]);
    }

    public function test_create_supply_with_invalid_supplier()
    {
        Sanctum::actingAs($this->cashier);

        $material = Material::create([
            'material_name' => 'Material',
            'material_price' => 20000,
            'unit' => 'kg',
            'material_type' => 'dry',
        ]);

        $response = $this->postJson('/api/supplies', [
            'supplier_id' => 99999,
            'supply_date' => now()->toDateString(),
            'items' => [
                [
                    'material_id' => $material->id,
                    'material_price' => 20000,
                    'quantity' => 10,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('supplier_id');
    }

    public function test_create_supply_with_invalid_material()
    {
        Sanctum::actingAs($this->cashier);

        $supplier = Supplier::create([
            'supplier_name' => 'Supplier',
            'supplier_address' => 'Address',
            'supplier_phone' => '08123456789',
        ]);

        $response = $this->postJson('/api/supplies', [
            'supplier_id' => $supplier->id,
            'supply_date' => now()->toDateString(),
            'items' => [
                [
                    'material_id' => 99999,
                    'material_price' => 20000,
                    'quantity' => 10,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('items.0.material_id');
    }

    public function test_create_supply_without_authorization()
    {
        $supplier = Supplier::create([
            'supplier_name' => 'Supplier',
            'supplier_address' => 'Address',
            'supplier_phone' => '08123456789',
        ]);

        $material = Material::create([
            'material_name' => 'Material',
            'material_price' => 20000,
            'unit' => 'kg',
            'material_type' => 'dry',
        ]);

        $response = $this->postJson('/api/supplies', [
            'supplier_id' => $supplier->id,
            'supply_date' => now()->toDateString(),
            'items' => [
                [
                    'material_id' => $material->id,
                    'material_price' => 20000,
                    'quantity' => 10,
                ],
            ],
        ]);

        $response->assertStatus(401);
    }

    public function test_create_supply_with_duplicate_materials()
    {
        Sanctum::actingAs($this->cashier);

        $supplier = Supplier::create([
            'supplier_name' => 'Supplier',
            'supplier_address' => 'Address',
            'supplier_phone' => '08123456789',
        ]);

        $material = Material::create([
            'material_name' => 'Material',
            'material_price' => 20000,
            'unit' => 'kg',
            'material_type' => 'dry',
        ]);

        $response = $this->postJson('/api/supplies', [
            'supplier_id' => $supplier->id,
            'supply_date' => now()->toDateString(),
            'items' => [
                [
                    'material_id' => $material->id,
                    'material_price' => 20000,
                    'quantity' => 10,
                ],
                [
                    'material_id' => $material->id,
                    'material_price' => 20000,
                    'quantity' => 5,
                ],
            ],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('items.1.material_id');
    }
}
