<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ItemControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_an_item_with_an_automatic_unique_qr_code(): void
    {
        $admin = $this->createUser('admin');
        $categories = $this->createCategories();

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/items', [
            'nis' => 'NIS-1001',
            'name' => 'Santri Satu',
            'gender' => 'L',
            'room' => 'A-1',
            'status_category_id' => $categories['status']->id,
            'tunggakan_category_id' => $categories['tunggakan']->id,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.item.nis', 'NIS-1001')
            ->assertJsonPath('data.item.status_category.name', 'Di Dalam')
            ->assertJsonPath('data.item.qr_code', fn (string $qrCode): bool => preg_match('/^PS-[A-Za-z0-9]{61}$/', $qrCode) === 1);
        $item = Item::query()->where('nis', 'NIS-1001')->firstOrFail();
        $this->assertModelExists($item);
        $this->assertSame(64, strlen($item->qr_code));

        $secondResponse = $this->actingAs($admin, 'sanctum')->postJson('/api/items', [
            'nis' => 'NIS-1002',
            'name' => 'Santri Dua',
            'gender' => 'P',
            'status_category_id' => $categories['status']->id,
            'tunggakan_category_id' => $categories['tunggakan']->id,
        ]);

        $secondResponse->assertCreated();
        $this->assertDatabaseCount('items', 2);
        $this->assertNotSame(
            $item->qr_code,
            Item::query()->where('nis', 'NIS-1002')->value('qr_code'),
        );
    }

    public function test_admin_can_search_filter_update_and_soft_delete_items(): void
    {
        $admin = $this->createUser('admin');
        $categories = $this->createCategories();
        $item = $this->createItem($categories, [
            'nis' => 'NIS-SEARCH-1',
            'name' => 'Ahmad Santri',
            'room' => 'A-1',
        ]);
        $this->createItem($categories, [
            'nis' => 'NIS-OTHER-2',
            'name' => 'Santri Lain',
            'room' => 'B-2',
        ]);

        $searchResponse = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/items?search=NIS-SEARCH-1&room=A-1&status_category_id='.$categories['status']->id
                .'&tunggakan_category_id='.$categories['tunggakan']->id
                .'&performa_category_id='.$categories['performa']->id.'&per_page=1');

        $searchResponse->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('data.items.0.name', 'Ahmad Santri')
            ->assertJsonPath('data.items.0.qr_code', $item->qr_code);

        $nameSearchResponse = $this->actingAs($admin, 'sanctum')->getJson('/api/items?search=Ahmad Santri');
        $nameSearchResponse->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.items.0.nis', 'NIS-SEARCH-1');

        $updateResponse = $this->actingAs($admin, 'sanctum')
            ->putJson("/api/items/{$item->id}", ['name' => 'Ahmad Diperbarui']);

        $updateResponse->assertOk()
            ->assertJsonPath('data.item.name', 'Ahmad Diperbarui')
            ->assertJsonPath('data.item.qr_code', $item->qr_code);
        $this->assertDatabaseHas('items', [
            'id' => $item->id,
            'name' => 'Ahmad Diperbarui',
            'qr_code' => $item->qr_code,
        ]);

        $deleteResponse = $this->actingAs($admin, 'sanctum')->deleteJson("/api/items/{$item->id}");

        $deleteResponse->assertOk();
        $this->assertSoftDeleted('items', ['id' => $item->id]);
    }

    public function test_item_creation_rejects_mismatched_category_type_and_client_qr_values(): void
    {
        $admin = $this->createUser('admin');
        $categories = $this->createCategories();

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/items', [
            'nis' => 'NIS-INVALID',
            'name' => 'Santri Uji',
            'gender' => 'L',
            'status_category_id' => $categories['tunggakan']->id,
            'tunggakan_category_id' => $categories['tunggakan']->id,
            'qr_code' => 'PS-client-supplied',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('errors.status_category_id.0', 'Kategori status keberadaan tidak valid.')
            ->assertJsonPath('errors.qr_code.0', 'Kode QR dibuat otomatis dan tidak dapat diisi.');
        $this->assertDatabaseMissing('items', ['nis' => 'NIS-INVALID']);
    }

    public function test_satpam_can_view_students_but_cannot_create_or_retrieve_qr(): void
    {
        $satpam = $this->createUser('satpam');
        $categories = $this->createCategories();
        $item = $this->createItem($categories);

        $showResponse = $this->actingAs($satpam, 'sanctum')->getJson("/api/items/{$item->id}");

        $showResponse->assertOk()
            ->assertJsonPath('data.item.nis', $item->nis)
            ->assertJsonMissingPath('data.item.qr_code');

        $createResponse = $this->actingAs($satpam, 'sanctum')->postJson('/api/items', [
            'nis' => 'NIS-FORBIDDEN',
            'name' => 'Tidak Diizinkan',
            'gender' => 'L',
            'status_category_id' => $categories['status']->id,
            'tunggakan_category_id' => $categories['tunggakan']->id,
        ]);
        $createResponse->assertForbidden();
        $this->assertDatabaseMissing('items', ['nis' => 'NIS-FORBIDDEN']);

        $qrResponse = $this->actingAs($satpam, 'sanctum')->getJson("/api/items/{$item->id}/qr");
        $qrResponse->assertForbidden();

        $teacher = $this->createUser('guru');
        $teacherShowResponse = $this->actingAs($teacher, 'sanctum')->getJson("/api/items/{$item->id}");
        $teacherShowResponse->assertOk();

        $teacherHistoryResponse = $this->actingAs($teacher, 'sanctum')->getJson("/api/items/{$item->id}/history");
        $teacherHistoryResponse->assertForbidden();
    }

    public function test_wali_only_sees_linked_children_and_foreign_item_details_return_404(): void
    {
        $wali = $this->createUser('wali');
        $categories = $this->createCategories();
        $ownItem = $this->createItem($categories, [
            'nis' => 'NIS-OWN',
            'wali_id' => $wali->id,
        ]);
        $otherItem = $this->createItem($categories, [
            'nis' => 'NIS-OTHER',
        ]);

        $listResponse = $this->actingAs($wali, 'sanctum')->getJson('/api/items');

        $listResponse->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $ownItem->id)
            ->assertJsonMissing(['nis' => 'NIS-OTHER']);

        $ownResponse = $this->actingAs($wali, 'sanctum')->getJson("/api/items/{$ownItem->id}");
        $ownResponse->assertOk();

        $foreignResponse = $this->actingAs($wali, 'sanctum')->getJson("/api/items/{$otherItem->id}");
        $foreignResponse->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');
    }

    public function test_admin_can_upload_jpg_photo_and_file_url_is_returned(): void
    {
        Storage::fake('public');
        $admin = $this->createUser('admin');
        $item = $this->createItem($this->createCategories());

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/items/{$item->id}/photo", [
                'photo' => UploadedFile::fake()->image('santri.jpg'),
            ]);

        $response->assertOk()
            ->assertJsonPath('data.item.nis', $item->nis);
        $item->refresh();
        $this->assertNotNull($item->photo);
        Storage::disk('public')->assertExists($item->photo);
        $this->assertStringContainsString('/storage/items/', $response->json('data.item.photo_url'));
    }

    public function test_photo_upload_rejects_files_over_two_megabytes_and_non_jpg_png_files(): void
    {
        Storage::fake('public');
        $admin = $this->createUser('admin');
        $item = $this->createItem($this->createCategories());

        $largePhotoResponse = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/items/{$item->id}/photo", [
                'photo' => UploadedFile::fake()->image('besar.jpg')->size(2049),
            ]);

        $largePhotoResponse->assertUnprocessable()
            ->assertJsonPath('errors.photo.0', 'Ukuran foto maksimal 2 MB.');
        $this->assertNull($item->fresh()->photo);
        Storage::disk('public')->assertDirectoryEmpty('items');

        $unsupportedPhotoResponse = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/items/{$item->id}/photo", [
                'photo' => UploadedFile::fake()->create('foto.gif', 10, 'image/gif'),
            ]);

        $unsupportedPhotoResponse->assertUnprocessable()
            ->assertJsonPath('success', false);
        $this->assertNull($item->fresh()->photo);
    }

    public function test_admin_can_generate_a_qr_image_for_a_student(): void
    {
        $admin = $this->createUser('admin');
        $item = $this->createItem($this->createCategories());

        $response = $this->actingAs($admin, 'sanctum')->getJson("/api/items/{$item->id}/qr");

        $response->assertOk()
            ->assertJsonPath('data.qr_code', $item->qr_code);
        $image = $response->json('data.image');
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $image);
        $this->assertStringContainsString('<svg', base64_decode(substr($image, strlen('data:image/svg+xml;base64,'))));
    }

    public function test_guardian_can_view_owned_student_history_but_not_another_students_history(): void
    {
        $wali = $this->createUser('wali');
        $categories = $this->createCategories();
        $ownItem = $this->createItem($categories, [
            'nis' => 'NIS-HISTORY-OWN',
            'wali_id' => $wali->id,
        ]);
        $otherItem = $this->createItem($categories, [
            'nis' => 'NIS-HISTORY-OTHER',
        ]);
        $scanner = $this->createUser('satpam');
        Attendance::query()->create([
            'item_id' => $ownItem->id,
            'scanned_by' => $scanner->id,
            'direction' => 'masuk',
            'scanned_at' => now(),
        ]);

        $historyResponse = $this->actingAs($wali, 'sanctum')
            ->getJson("/api/items/{$ownItem->id}/history");

        $historyResponse->assertOk()
            ->assertJsonCount(1, 'data.attendances')
            ->assertJsonPath('data.attendances.0.direction', 'masuk')
            ->assertJsonPath('meta.attendances.total', 1);

        $foreignHistoryResponse = $this->actingAs($wali, 'sanctum')
            ->getJson("/api/items/{$otherItem->id}/history");
        $foreignHistoryResponse->assertNotFound();
    }

    private function createUser(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_active' => true,
        ]);
    }

    /**
     * @return array{status: Category, tunggakan: Category, performa: Category}
     */
    private function createCategories(): array
    {
        return [
            'status' => Category::query()->create([
                'name' => 'Di Dalam',
                'type' => 'status_keberadaan',
            ]),
            'tunggakan' => Category::query()->create([
                'name' => 'Belum Jatuh Tempo',
                'type' => 'tunggakan',
            ]),
            'performa' => Category::query()->create([
                'name' => 'Baik',
                'type' => 'performa_belajar',
            ]),
        ];
    }

    /**
     * @param  array{status: Category, tunggakan: Category, performa: Category}  $categories
     * @param  array<string, mixed>  $attributes
     */
    private function createItem(array $categories, array $attributes = []): Item
    {
        return Item::query()->create(array_merge([
            'nis' => 'NIS-'.fake()->unique()->numerify('#####'),
            'name' => 'Santri Uji',
            'gender' => 'L',
            'status_category_id' => $categories['status']->id,
            'tunggakan_category_id' => $categories['tunggakan']->id,
            'performa_category_id' => $categories['performa']->id,
        ], $attributes));
    }
}
