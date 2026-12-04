<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_list_and_view_categories(): void
    {
        $satpam = User::factory()->create([
            'role' => 'satpam',
            'is_active' => true,
        ]);
        $category = Category::query()->create([
            'name' => 'Di Dalam',
            'type' => 'status_keberadaan',
        ]);

        $listResponse = $this->actingAs($satpam, 'sanctum')
            ->getJson('/api/categories?type=status_keberadaan&per_page=1');

        $listResponse->assertOk()
            ->assertJsonPath('data.categories.0.name', 'Di Dalam')
            ->assertJsonPath('meta.total', 1);

        $showResponse = $this->actingAs($satpam, 'sanctum')
            ->getJson("/api/categories/{$category->id}");

        $showResponse->assertOk()
            ->assertJsonPath('data.category.type', 'status_keberadaan');
    }

    public function test_admin_can_create_update_and_delete_a_category(): void
    {
        $admin = $this->createAdmin();

        $createResponse = $this->actingAs($admin, 'sanctum')->postJson('/api/categories', [
            'name' => 'Perlu Pembinaan',
            'type' => 'performa_belajar',
            'description' => 'Nilai di bawah ambang.',
            'color' => '#dc2626',
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.category.name', 'Perlu Pembinaan');
        $categoryId = $createResponse->json('data.category.id');
        $this->assertDatabaseHas('categories', [
            'id' => $categoryId,
            'type' => 'performa_belajar',
            'name' => 'Perlu Pembinaan',
        ]);

        $updateResponse = $this->actingAs($admin, 'sanctum')
            ->putJson("/api/categories/{$categoryId}", [
                'name' => 'Pembinaan',
                'color' => '#b91c1c',
            ]);

        $updateResponse->assertOk()
            ->assertJsonPath('data.category.name', 'Pembinaan')
            ->assertJsonPath('data.category.color', '#b91c1c');
        $this->assertDatabaseHas('categories', [
            'id' => $categoryId,
            'name' => 'Pembinaan',
            'type' => 'performa_belajar',
        ]);

        $deleteResponse = $this->actingAs($admin, 'sanctum')->deleteJson("/api/categories/{$categoryId}");

        $deleteResponse->assertOk();
        $this->assertDatabaseMissing('categories', ['id' => $categoryId]);
    }

    public function test_non_admin_cannot_write_categories(): void
    {
        $satpam = User::factory()->create([
            'role' => 'satpam',
            'is_active' => true,
        ]);

        $response = $this->actingAs($satpam, 'sanctum')->postJson('/api/categories', [
            'name' => 'Kategori Ilegal',
            'type' => 'status_keberadaan',
        ]);

        $response->assertForbidden()
            ->assertJsonPath('success', false);
        $this->assertDatabaseMissing('categories', ['name' => 'Kategori Ilegal']);
    }

    public function test_category_name_must_be_unique_within_its_type(): void
    {
        $admin = $this->createAdmin();
        Category::query()->create([
            'name' => 'Lunas',
            'type' => 'tunggakan',
        ]);

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/categories', [
            'name' => 'Lunas',
            'type' => 'tunggakan',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('errors.name.0', 'Nama kategori sudah digunakan pada tipe tersebut.');
        $this->assertDatabaseCount('categories', 1);
    }

    public function test_category_cannot_be_deleted_or_retyped_while_used_by_a_student(): void
    {
        $admin = $this->createAdmin();
        $statusCategory = Category::query()->create([
            'name' => 'Di Dalam',
            'type' => 'status_keberadaan',
        ]);
        $tunggakanCategory = Category::query()->create([
            'name' => 'Belum Jatuh Tempo',
            'type' => 'tunggakan',
        ]);
        $item = Item::query()->create([
            'nis' => 'NIS-CATEGORY',
            'name' => 'Santri Uji',
            'gender' => 'L',
            'status_category_id' => $statusCategory->id,
            'tunggakan_category_id' => $tunggakanCategory->id,
        ]);
        $item->delete();

        $deleteResponse = $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/categories/{$statusCategory->id}");

        $deleteResponse->assertStatus(409)
            ->assertJsonPath('success', false);
        $this->assertDatabaseHas('categories', ['id' => $statusCategory->id]);
        $this->assertModelExists($item);

        $updateResponse = $this->actingAs($admin, 'sanctum')
            ->putJson("/api/categories/{$statusCategory->id}", [
                'type' => 'tunggakan',
            ]);

        $updateResponse->assertStatus(409)
            ->assertJsonPath('success', false);
        $this->assertDatabaseHas('categories', [
            'id' => $statusCategory->id,
            'type' => 'status_keberadaan',
        ]);
    }

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
    }
}
