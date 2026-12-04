<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Grade;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GradeControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_grade_average_recalculates_performance_category_on_create_update_and_delete(): void
    {
        $teacher = $this->createUser('guru');
        $wali = $this->createUser('wali');
        $item = $this->createItem($wali);

        $firstResponse = $this->actingAs($teacher, 'sanctum')->postJson('/api/grades', [
            'item_id' => $item->id,
            'subject' => 'Matematika',
            'assessment' => 'UTS',
            'semester' => '2026/Ganjil',
            'score' => 80,
        ]);
        $firstResponse->assertCreated()
            ->assertJsonPath('data.grade.teacher_id', $teacher->id);
        $firstGradeId = $firstResponse->json('data.grade.id');
        $this->assertSame('Baik', $item->fresh()->performaCategory->name);

        $secondResponse = $this->actingAs($teacher, 'sanctum')->postJson('/api/grades', [
            'item_id' => $item->id,
            'subject' => 'Bahasa Indonesia',
            'assessment' => 'UTS',
            'semester' => '2026/Ganjil',
            'score' => 90,
        ]);
        $secondResponse->assertCreated();
        $secondGradeId = $secondResponse->json('data.grade.id');
        $this->assertSame('Sangat Baik', $item->fresh()->performaCategory->name);

        $updateResponse = $this->actingAs($teacher, 'sanctum')
            ->putJson("/api/grades/{$secondGradeId}", ['score' => 70]);
        $updateResponse->assertOk()
            ->assertJsonPath('data.grade.score', '70.00');
        $this->assertSame('Baik', $item->fresh()->performaCategory->name);

        $deleteFirstResponse = $this->actingAs($teacher, 'sanctum')
            ->deleteJson("/api/grades/{$firstGradeId}");
        $deleteFirstResponse->assertOk();
        $this->assertSame('Cukup', $item->fresh()->performaCategory->name);

        $deleteSecondResponse = $this->actingAs($teacher, 'sanctum')
            ->deleteJson("/api/grades/{$secondGradeId}");
        $deleteSecondResponse->assertOk();
        $this->assertNull($item->fresh()->performa_category_id);
        $this->assertDatabaseMissing('grades', ['id' => $firstGradeId]);
        $this->assertDatabaseMissing('grades', ['id' => $secondGradeId]);
    }

    public function test_teacher_cannot_update_or_delete_another_teachers_grade(): void
    {
        $teacher = $this->createUser('guru');
        $owner = $this->createUser('guru');
        $wali = $this->createUser('wali');
        $item = $this->createItem($wali);
        $grade = $this->createGrade($item, $owner, 80);

        $updateResponse = $this->actingAs($teacher, 'sanctum')
            ->putJson("/api/grades/{$grade->id}", ['score' => 90]);
        $updateResponse->assertForbidden();

        $deleteResponse = $this->actingAs($teacher, 'sanctum')
            ->deleteJson("/api/grades/{$grade->id}");
        $deleteResponse->assertForbidden();
        $this->assertDatabaseHas('grades', [
            'id' => $grade->id,
            'teacher_id' => $owner->id,
            'score' => 80,
        ]);
    }

    public function test_wali_can_only_view_grades_for_linked_children(): void
    {
        $wali = $this->createUser('wali');
        $otherWali = $this->createUser('wali');
        $teacher = $this->createUser('guru');
        $ownItem = $this->createItem($wali);
        $otherItem = $this->createItem($otherWali);
        $ownGrade = $this->createGrade($ownItem, $teacher, 88);
        $otherGrade = $this->createGrade($otherItem, $teacher, 55);

        $listResponse = $this->actingAs($wali, 'sanctum')->getJson('/api/grades');
        $listResponse->assertOk()
            ->assertJsonCount(1, 'data.grades')
            ->assertJsonPath('data.grades.0.id', $ownGrade->id);

        $foreignResponse = $this->actingAs($wali, 'sanctum')->getJson("/api/grades/{$otherGrade->id}");
        $foreignResponse->assertNotFound();
    }

    public function test_grade_score_validation_rejects_values_outside_zero_to_one_hundred(): void
    {
        $teacher = $this->createUser('guru');
        $wali = $this->createUser('wali');
        $item = $this->createItem($wali);

        $response = $this->actingAs($teacher, 'sanctum')->postJson('/api/grades', [
            'item_id' => $item->id,
            'subject' => 'Matematika',
            'assessment' => 'Harian',
            'semester' => '2026/Ganjil',
            'score' => 101,
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('errors.score.0', 'Nilai harus berada di antara 0 sampai 100.');
        $this->assertDatabaseCount('grades', 0);
    }

    public function test_admin_can_configure_the_performance_average_thresholds(): void
    {
        config(['pantau.performance_thresholds.sangat_baik' => 90]);
        $admin = $this->createUser('admin');
        $teacher = $this->createUser('guru');
        $wali = $this->createUser('wali');
        $item = $this->createItem($wali);

        $response = $this->actingAs($admin, 'sanctum')->postJson('/api/grades', [
            'item_id' => $item->id,
            'teacher_id' => $teacher->id,
            'subject' => 'Matematika',
            'assessment' => 'Harian',
            'semester' => '2026/Ganjil',
            'score' => 85,
        ]);

        $response->assertCreated();
        $this->assertSame('Baik', $item->fresh()->performaCategory->name);
    }

    private function createUser(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function createItem(User $wali): Item
    {
        $inside = Category::query()->firstOrCreate([
            'name' => 'Di Dalam',
            'type' => 'status_keberadaan',
        ]);
        $tunggakan = Category::query()->firstOrCreate([
            'name' => 'Belum Jatuh Tempo',
            'type' => 'tunggakan',
        ]);
        $performa = [];

        foreach (['Sangat Baik', 'Baik', 'Cukup', 'Perlu Pembinaan'] as $name) {
            $performa[$name] = Category::query()->firstOrCreate([
                'name' => $name,
                'type' => 'performa_belajar',
            ]);
        }

        return Item::query()->create([
            'nis' => 'NIS-'.fake()->unique()->numerify('#####'),
            'name' => 'Santri Uji',
            'gender' => 'L',
            'wali_id' => $wali->id,
            'status_category_id' => $inside->id,
            'tunggakan_category_id' => $tunggakan->id,
            'performa_category_id' => $performa['Perlu Pembinaan']->id,
        ]);
    }

    private function createGrade(Item $item, User $teacher, float $score): Grade
    {
        return Grade::query()->create([
            'item_id' => $item->id,
            'teacher_id' => $teacher->id,
            'subject' => 'Matematika',
            'assessment' => 'UTS',
            'semester' => '2026/Ganjil',
            'score' => $score,
        ]);
    }
}
