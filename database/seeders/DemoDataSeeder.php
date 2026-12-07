<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Grade;
use App\Models\Item;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\User;
use App\Services\GradeService;
use Illuminate\Database\Seeder;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    private const DEMO_PASSWORD = 'password';

    /**
     * Run the database seeds.
     */
    public function run(GradeService $gradeService): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Data dummy hanya boleh dibuat pada environment local atau testing.');
        }

        $categoryIds = $this->getCategoryIds();
        $pengurus = $this->createUsers('admin', 'Pengurus', 'demo.pengurus.', 3, 0);
        $walis = $this->createUsers('wali', 'Wali Santri', 'demo.wali.', 12, 100);
        $satpams = $this->createUsers('satpam', 'Satpam', 'demo.satpam.', 2, 200);
        $teachers = $this->createUsers('guru', 'Guru', 'demo.guru.', 5, 300);
        $items = $this->createItems($walis, $pengurus, $categoryIds);

        $this->createTransactions($items, $pengurus, $satpams);
        $this->createGrades($items, $teachers, $gradeService);
    }

    /**
     * @return array<string, array<string, int>>
     */
    private function getCategoryIds(): array
    {
        $categoryNames = [
            'status_keberadaan' => ['Di Dalam', 'Di Luar', 'Izin'],
            'tunggakan' => ['Lunas', 'Belum Jatuh Tempo', 'Menunggak'],
            'performa_belajar' => ['Sangat Baik', 'Baik', 'Cukup', 'Perlu Pembinaan'],
        ];
        $categoryIds = [];

        foreach ($categoryNames as $type => $names) {
            foreach ($names as $name) {
                $categoryId = Category::query()
                    ->where('type', $type)
                    ->where('name', $name)
                    ->value('id');

                if (! is_numeric($categoryId)) {
                    throw new RuntimeException('Kategori awal belum tersedia. Jalankan AdminSeeder terlebih dahulu.');
                }

                $categoryIds[$type][$name] = (int) $categoryId;
            }
        }

        return $categoryIds;
    }

    /**
     * @return list<User>
     */
    private function createUsers(
        string $role,
        string $namePrefix,
        string $emailPrefix,
        int $count,
        int $phoneOffset,
    ): array {
        $users = [];

        for ($number = 1; $number <= $count; $number++) {
            $users[] = User::query()->updateOrCreate(
                ['email' => sprintf('%s%02d@pantausantri.test', $emailPrefix, $number)],
                [
                    'name' => sprintf('%s %02d', $namePrefix, $number),
                    'phone' => sprintf('08%010d', $phoneOffset + $number),
                    'password' => self::DEMO_PASSWORD,
                    'role' => $role,
                    'is_active' => true,
                ],
            );
        }

        return $users;
    }

    /**
     * @param  list<User>  $walis
     * @param  list<User>  $pengurus
     * @param  array<string, array<string, int>>  $categoryIds
     * @return list<Item>
     */
    private function createItems(array $walis, array $pengurus, array $categoryIds): array
    {
        $items = [];
        $statusNames = [
            5 => 'Izin',
            6 => 'Di Luar',
        ];
        $tunggakanNames = ['Lunas', 'Belum Jatuh Tempo', 'Menunggak'];
        $performaNames = ['Sangat Baik', 'Baik', 'Cukup', 'Perlu Pembinaan'];

        for ($number = 1; $number <= 20; $number++) {
            $statusName = $statusNames[$number] ?? 'Di Dalam';
            $wali = $walis[($number - 1) % count($walis)];

            $items[] = Item::query()->updateOrCreate(
                ['nis' => sprintf('DEMO-%06d', $number)],
                [
                    'name' => sprintf('Santri Demo %02d', $number),
                    'gender' => $number % 2 === 0 ? 'P' : 'L',
                    'birth_date' => sprintf('%d-01-%02d', 2006 + ($number % 4), 1 + ($number % 28)),
                    'room' => sprintf('Kamar %s-%02d', $number % 2 === 0 ? 'A' : 'B', 1 + ($number % 5)),
                    'qr_code' => sprintf('PS-DEMO%057d', $number),
                    'father_name' => sprintf('Ayah Demo %02d', $number),
                    'mother_name' => sprintf('Ibu Demo %02d', $number),
                    'parent_phone' => sprintf('08%010d', 400 + $number),
                    'address' => sprintf('Alamat dummy santri ke-%02d', $number),
                    'wali_id' => $wali->id,
                    'pic_id' => $pengurus[0]->id,
                    'status_category_id' => $categoryIds['status_keberadaan'][$statusName],
                    'tunggakan_category_id' => $categoryIds['tunggakan'][$tunggakanNames[($number - 1) % count($tunggakanNames)]],
                    'performa_category_id' => $categoryIds['performa_belajar'][$performaNames[($number - 1) % count($performaNames)]],
                    'is_active' => true,
                ],
            );
        }

        return $items;
    }

    /**
     * @param  list<Item>  $items
     * @param  list<User>  $pengurus
     * @param  list<User>  $satpams
     */
    private function createTransactions(array $items, array $pengurus, array $satpams): void
    {
        $scenarios = [
            ['status' => 'diajukan', 'item' => 1, 'reason' => 'Keperluan keluarga.'],
            ['status' => 'disetujui', 'item' => 2, 'reason' => 'Pemeriksaan kesehatan.'],
            ['status' => 'ditolak', 'item' => 3, 'reason' => 'Acara keluarga.'],
            ['status' => 'dibatalkan', 'item' => 4, 'reason' => 'Rencana berubah.'],
            ['status' => 'berlangsung', 'item' => 5, 'reason' => 'Keperluan keluarga.'],
            ['status' => 'terlambat', 'item' => 6, 'reason' => 'Kunjungan keluarga.'],
            ['status' => 'selesai', 'item' => 7, 'reason' => 'Pemeriksaan kesehatan.'],
            ['status' => 'disetujui', 'item' => 8, 'reason' => 'Keperluan keluarga.'],
        ];
        $now = now();
        $approvedStatuses = ['disetujui', 'berlangsung', 'terlambat', 'selesai'];

        foreach ($scenarios as $index => $scenario) {
            $number = $index + 1;
            $status = $scenario['status'];
            $leaveDate = match ($status) {
                'berlangsung' => $now->copy()->subHours(2),
                'terlambat' => $now->copy()->subDays(3),
                'selesai' => $now->copy()->subDays(6),
                default => $now->copy()->addDays($number),
            };
            $returnDate = match ($status) {
                'berlangsung' => $now->copy()->addHours(4),
                'terlambat' => $now->copy()->subDays(2),
                'selesai' => $now->copy()->subDays(5),
                default => $leaveDate->copy()->addDay(),
            };
            $decidedAt = in_array($status, [...$approvedStatuses, 'ditolak'], true)
                ? $now->copy()->subMinutes($number)
                : null;
            $item = $items[$scenario['item'] - 1];

            $transaction = Transaction::query()->updateOrCreate(
                ['permission_number' => sprintf('DEMO-IZIN-%04d', $number)],
                [
                    'item_id' => $item->id,
                    'requested_by' => $item->wali_id,
                    'reason' => $scenario['reason'],
                    'leave_date' => $leaveDate,
                    'return_date' => $returnDate,
                    'status' => $status,
                    'reject_reason' => $status === 'ditolak' ? 'Jadwal kegiatan pondok tidak memungkinkan.' : null,
                    'decided_at' => $decidedAt,
                ],
            );

            foreach (['pengurus' => $pengurus[0], 'satpam' => $satpams[0]] as $witnessRole => $witness) {
                $decision = match (true) {
                    $status === 'ditolak' && $witnessRole === 'pengurus' => 'tolak',
                    in_array($status, $approvedStatuses, true) => 'setuju',
                    default => 'menunggu',
                };
                $hasDecided = $decision !== 'menunggu';

                TransactionDetail::query()->updateOrCreate(
                    [
                        'transaction_id' => $transaction->id,
                        'witness_role' => $witnessRole,
                    ],
                    [
                        'witness_id' => $hasDecided ? $witness->id : null,
                        'decision' => $decision,
                        'note' => $decision === 'tolak'
                            ? 'Jadwal kegiatan pondok tidak memungkinkan.'
                            : ($decision === 'setuju' ? 'Disetujui untuk kebutuhan demo.' : null),
                        'decided_at' => $hasDecided ? $decidedAt : null,
                    ],
                );
            }
        }
    }

    /**
     * @param  list<Item>  $items
     * @param  list<User>  $teachers
     */
    private function createGrades(array $items, array $teachers, GradeService $gradeService): void
    {
        $subjects = ['Matematika', 'Bahasa Indonesia', 'Fiqih'];
        $assessments = ['Harian', 'UTS', 'UAS'];

        foreach ($items as $itemIndex => $item) {
            foreach ($subjects as $subjectIndex => $subject) {
                $teacher = $teachers[($itemIndex + $subjectIndex) % count($teachers)];
                $identity = [
                    'item_id' => $item->id,
                    'teacher_id' => $teacher->id,
                    'subject' => $subject,
                    'assessment' => $assessments[$subjectIndex],
                    'semester' => '2026/Ganjil',
                ];
                $gradeData = [
                    'score' => 55 + (($itemIndex * count($subjects) + $subjectIndex * 7) % 46),
                    'notes' => 'Nilai dummy untuk pengujian.',
                ];
                $grade = Grade::query()->where($identity)->first();

                if ($grade === null) {
                    $gradeService->create($identity + $gradeData);

                    continue;
                }

                $gradeService->update($grade, $gradeData);
            }
        }
    }
}
