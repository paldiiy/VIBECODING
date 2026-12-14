<?php

namespace Database\Seeders;

use App\Enums\CategoryGroup;
use App\Enums\Priority;
use App\Enums\ResolutionType;
use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Location;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\TicketHistory;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = $this->seedAdmin();
        $student = $this->seedStudent($admin);
        $categories = $this->seedCategories();
        $locations = $this->seedLocations();
        $this->seedSlaPolicies();
        $this->seedTickets($admin, $student, $categories, $locations);
    }

    private function seedAdmin(): User
    {
        return User::create([
            'name' => 'Admin CampusCare',
            'nim' => null,
            'email' => 'admin@campuscare.test',
            'password' => 'Admin123!',
            'role' => Role::Admin,
            'is_active' => true,
            'created_by' => null,
        ]);
    }

    private function seedStudent(User $admin): User
    {
        return User::create([
            'name' => 'Mahasiswa Demo',
            'nim' => '1234567890',
            'email' => 'mahasiswa@campuscare.test',
            'password' => 'Mahasiswa123!',
            'role' => Role::Mahasiswa,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);
    }

    /**
     * @return array<int, Category>
     */
    private function seedCategories(): array
    {
        $rows = [
            ['Korsleting & Listrik', CategoryGroup::Gedung],
            ['AC & Ventilasi', CategoryGroup::Gedung],
            ['Proyektor & Audio Kelas', CategoryGroup::Gedung],
            ['Perabot Kelas', CategoryGroup::Gedung],
            ['Plumbing & Kebocoran', CategoryGroup::Gedung],
            ['Jaringan & Internet', CategoryGroup::IT],
            ['Komputer Lab', CategoryGroup::IT],
            ['Printer & Scanner', CategoryGroup::IT],
        ];

        return collect($rows)->map(fn (array $row) => Category::create([
            'name' => $row[0],
            'group' => $row[1],
            'is_active' => true,
        ]))->all();
    }

    /**
     * @return array<int, Location>
     */
    private function seedLocations(): array
    {
        $rows = [
            ['Gedung A', 'Ruang A101'],
            ['Gedung A', 'Lab Komputer A201'],
            ['Gedung B', 'Ruang B101'],
            ['Gedung B', 'Ruang B202'],
            ['Gedung C', 'Ruang C301'],
            ['Gedung IT', 'Ruang Server'],
            ['Perpustakaan', 'Lantai 1'],
            ['Auditorium', null],
        ];

        return collect($rows)->map(fn (array $row) => Location::create([
            'building' => $row[0],
            'room' => $row[1],
            'is_active' => true,
        ]))->all();
    }

    private function seedSlaPolicies(): void
    {
        foreach (Priority::cases() as $priority) {
            SlaPolicy::create([
                'priority' => $priority->value,
                'response_hours' => $priority->defaultHours()['response'],
                'resolution_hours' => $priority->defaultHours()['resolution'],
            ]);
        }
    }

    /**
     * @param  array<int, Category>  $categories
     * @param  array<int, Location>  $locations
     */
    private function seedTickets(User $admin, User $student, array $categories, array $locations): void
    {
        $now = now();
        $year = $now->year;

        $samples = [
            [
                'title' => 'AC ruang A101 tidak dingin sejak pagi',
                'description' => 'AC menyala tetapi tidak mengeluarkan udara dingin. Ruangan terasa panas dan mengganggu kegiatan belajar.',
                'priority' => Priority::Tinggi,
                'category' => 1,
                'location' => 0,
                'state' => TicketStatus::Open,
                'age_hours' => 30,
            ],
            [
                'title' => 'Proyektor ruang B101 mati saat presentasi',
                'description' => 'Proyektor tiba-tiba mati setelah sepuluh menit digunakan. Lampu indikator berkedip merah.',
                'priority' => Priority::Sedang,
                'category' => 2,
                'location' => 2,
                'state' => TicketStatus::InProgress,
                'age_hours' => 6,
            ],
            [
                'title' => 'Internet Lab Komputer A201 sangat lambat',
                'description' => 'Koneksi internet hanya sekitar 1 Mbps padahal biasanya stabil. Praktikum hari ini terhambat.',
                'priority' => Priority::Darurat,
                'category' => 5,
                'location' => 1,
                'state' => TicketStatus::InProgress,
                'age_hours' => 2,
            ],
            [
                'title' => 'Kursi kuliah patah di ruang C301',
                'description' => 'Sandaran kursi patah dan berbahaya jika dipakai. Mohon segera diganti agar tidak melukai mahasiswa.',
                'priority' => Priority::Rendah,
                'category' => 3,
                'location' => 4,
                'state' => TicketStatus::Resolved,
                'age_hours' => 96,
            ],
            [
                'title' => 'Printer ruang perpustakaan tidak bisa mencetak',
                'description' => 'Printer menyala tetapi setiap dokumen tertahan di antrean dan tidak keluar hasil cetakan.',
                'priority' => Priority::Sedang,
                'category' => 7,
                'location' => 6,
                'state' => TicketStatus::Open,
                'age_hours' => 10,
            ],
        ];

        $sequence = 1;

        foreach ($samples as $sample) {
            $priority = $sample['priority'];
            $category = $categories[$sample['category']];
            $location = $locations[$sample['location']];
            $state = $sample['state'];

            $createdAt = $now->copy()->subHours($sample['age_hours']);
            [$responseHours, $resolutionHours] = [
                $priority->defaultHours()['response'],
                $priority->defaultHours()['resolution'],
            ];

            $assignee = $state === TicketStatus::Open ? null : $admin;
            $respondedAt = $assignee ? $createdAt->copy()->addHours(min($responseHours, 1)) : null;
            $resolvedAt = $state === TicketStatus::Resolved
                ? $createdAt->copy()->addHours(min($resolutionHours, 20))
                : null;

            $version = match ($state) {
                TicketStatus::Open => 1,
                TicketStatus::InProgress => 2,
                TicketStatus::Resolved => 3,
            };

            $ticket = Ticket::forceCreate([
                'code' => 'CC-'.$year.'-'.str_pad((string) $sequence++, 4, '0', STR_PAD_LEFT),
                'user_id' => $student->id,
                'category_id' => $category->id,
                'location_id' => $location->id,
                'assignee_id' => $assignee?->id,
                'title' => $sample['title'],
                'description' => $sample['description'],
                'priority' => $priority->value,
                'status' => $state->value,
                'version' => $version,
                'response_due_at' => $createdAt->copy()->addHours($responseHours),
                'resolution_due_at' => $createdAt->copy()->addHours($resolutionHours),
                'responded_at' => $respondedAt,
                'resolved_at' => $resolvedAt,
                'resolution_type' => $state === TicketStatus::Resolved ? ResolutionType::Repaired->value : null,
                'resolution_note' => $state === TicketStatus::Resolved
                    ? 'Kursi sudah diganti dengan unit baru dan diuji coba.'
                    : null,
                'rating' => $state === TicketStatus::Resolved ? 5 : null,
                'review' => $state === TicketStatus::Resolved ? 'Penanganan cepat, kursi pengganti sudah nyaman.' : null,
                'created_at' => $createdAt,
                'updated_at' => $resolvedAt ?? $respondedAt ?? $createdAt,
            ]);

            TicketHistory::forceCreate([
                'ticket_id' => $ticket->id,
                'user_id' => $student->id,
                'action' => 'created',
                'from_status' => null,
                'to_status' => TicketStatus::Open->value,
                'from_version' => 0,
                'to_version' => 1,
                'note' => 'Tiket dibuat.',
                'ip_address' => '127.0.0.1',
                'created_at' => $createdAt,
            ]);

            if ($assignee) {
                TicketHistory::forceCreate([
                    'ticket_id' => $ticket->id,
                    'user_id' => $admin->id,
                    'action' => 'claimed',
                    'from_status' => TicketStatus::Open->value,
                    'to_status' => TicketStatus::InProgress->value,
                    'from_version' => 1,
                    'to_version' => 2,
                    'note' => 'Tiket diambil oleh '.$admin->name.'.',
                    'ip_address' => '127.0.0.1',
                    'created_at' => $respondedAt ?? $createdAt,
                ]);
            }

            if ($state === TicketStatus::Resolved && $resolvedAt) {
                TicketHistory::forceCreate([
                    'ticket_id' => $ticket->id,
                    'user_id' => $admin->id,
                    'action' => 'resolved',
                    'from_status' => TicketStatus::InProgress->value,
                    'to_status' => TicketStatus::Resolved->value,
                    'from_version' => 2,
                    'to_version' => 3,
                    'note' => $ticket->resolution_note,
                    'ip_address' => '127.0.0.1',
                    'created_at' => $resolvedAt,
                ]);
            }

            if ($state === TicketStatus::InProgress) {
                TicketComment::forceCreate([
                    'ticket_id' => $ticket->id,
                    'user_id' => $admin->id,
                    'body' => 'Teknisi sedang menuju lokasi. Mohon tunggu di tempat.',
                    'created_at' => $createdAt->copy()->addMinutes(30),
                    'updated_at' => $createdAt->copy()->addMinutes(30),
                ]);
            }
        }
    }
}
