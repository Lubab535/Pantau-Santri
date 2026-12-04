<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Grade;
use App\Models\Item;
use Illuminate\Support\Facades\DB;
use LogicException;

class GradeService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Grade
    {
        return DB::transaction(function () use ($data): Grade {
            $item = Item::query()->whereKey($data['item_id'])->lockForUpdate()->firstOrFail();
            $grade = $item->grades()->create($data);
            $this->updatePerformanceCategory($item);

            return $grade->refresh()->load(['item', 'teacher']);
        }, attempts: 3);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Grade $grade, array $data): Grade
    {
        return DB::transaction(function () use ($grade, $data): Grade {
            $item = Item::query()->whereKey($grade->item_id)->lockForUpdate()->firstOrFail();
            $lockedGrade = Grade::query()
                ->whereKey($grade->id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedGrade->update($data);
            $this->updatePerformanceCategory($item);

            return $lockedGrade->refresh()->load(['item', 'teacher']);
        }, attempts: 3);
    }

    public function delete(Grade $grade): void
    {
        DB::transaction(function () use ($grade): void {
            $item = Item::query()->whereKey($grade->item_id)->lockForUpdate()->firstOrFail();
            $lockedGrade = Grade::query()
                ->whereKey($grade->id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedGrade->delete();
            $this->updatePerformanceCategory($item);
        }, attempts: 3);
    }

    private function updatePerformanceCategory(Item $item): void
    {
        $averageScore = $item->grades()->avg('score');

        if ($averageScore === null) {
            $item->update(['performa_category_id' => null]);

            return;
        }

        $thresholds = config('pantau.performance_thresholds');

        if (
            ! is_array($thresholds)
            || ! isset($thresholds['sangat_baik'], $thresholds['baik'], $thresholds['cukup'])
            || ! is_numeric($thresholds['sangat_baik'])
            || ! is_numeric($thresholds['baik'])
            || ! is_numeric($thresholds['cukup'])
        ) {
            throw new LogicException('Ambang batas performa belajar belum dikonfigurasi dengan benar.');
        }

        $categoryName = match (true) {
            $averageScore >= $thresholds['sangat_baik'] => 'Sangat Baik',
            $averageScore >= $thresholds['baik'] => 'Baik',
            $averageScore >= $thresholds['cukup'] => 'Cukup',
            default => 'Perlu Pembinaan',
        };
        $categoryId = Category::query()
            ->where('type', 'performa_belajar')
            ->where('name', $categoryName)
            ->value('id');

        if (! is_numeric($categoryId)) {
            throw new LogicException("Kategori performa belajar {$categoryName} belum tersedia.");
        }

        $item->update(['performa_category_id' => (int) $categoryId]);
    }
}
