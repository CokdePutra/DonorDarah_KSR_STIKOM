<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Guest;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Admin Panitia',
            'email' => 'admin@donor.test',
            'password' => 'password',
            'role' => 'admin',
        ]);

        // Hanya akun admin jika SEED_DEMO=false
        if (! filter_var(env('SEED_DEMO', true), FILTER_VALIDATE_BOOL)) {
            return;
        }

        $names = ['Cokorda Gde Putra Widnyana Surya', 'Made Arya', 'Putu Sari', 'Kadek Dwi', 'Komang Adi', 'Ketut Wira', 'Gede Surya', 'Ayu Lestari',
            'Nyoman Budi', 'Wayan Eka', 'Dewa Agung', 'Intan Permata', 'Rizky Pratama', 'Nadia Putri', 'Bayu Saputra',
            'Dinda Maharani', 'Agus Setiawan', 'Sinta Dewi', 'Yoga Mahendra', 'Citra Kirana'];
        $blood = config('donor.blood_types');
        $prodi = config('donor.prodi');

        $users = collect();
        foreach ($names as $i => $name) {
            $users->push(User::create([
                'name' => $name,
                'nim' => (string) (230030040 + $i),
                'email' => $i === 0 ? 'cokde@student.test' : 'mhs'.($i + 1).'@student.test',
                'password' => 'password',
                'phone' => '0812'.str_pad((string) (3000000 + $i * 137), 8, '0', STR_PAD_LEFT),
                'prodi' => $prodi[$i % count($prodi)],
                'angkatan' => 2021 + ($i % 5),
                'blood_type' => $blood[$i % 4],
            ]));
        }

        $events = [
            ['Donor Darah STIKOM Bali Mei 2025', '2025-05-12', 'finished'],
            ['Donor Darah STIKOM Bali Oktober 2025', '2025-10-15', 'finished'],
            ['Donor Darah STIKOM Bali April 2026', '2026-04-20', 'finished'],
            ['DONOR DARAH STIKOM BALI 2026', '2026-10-20', 'open'],
        ];

        foreach ($events as $idx => [$name, $date, $status]) {
            $event = Event::create([
                'name' => $name,
                'description' => "Kegiatan donor darah rutin ITB STIKOM Bali bekerja sama dengan PMI. Satu kantong darah Anda dapat menyelamatkan hingga tiga nyawa.\n\nSyarat umum: usia 17–60 tahun, berat badan minimal 45 kg, sehat, cukup tidur, dan sudah sarapan.",
                'date' => $date,
                'start_time' => '09:00',
                'end_time' => '15:00',
                'location' => 'Aula ITB STIKOM Bali',
                'registration_deadline' => date('Y-m-d 23:59:00', strtotime($date.' -1 day')),
                'status' => $status,
                'created_by' => $admin->id,
            ]);

            $participants = $users->shuffle()->take($status === 'open' ? 8 : 12 + $idx);
            foreach ($participants as $u) {
                Registration::createFor($event, [
                    'user_id' => $u->id,
                    'status' => $status === 'finished' ? Registration::DONATED : Registration::REGISTERED,
                    'donated_at' => $status === 'finished' ? $date.' 10:00:00' : null,
                    'verified_by' => $status === 'finished' ? $admin->id : null,
                ]);
            }

            if ($status === 'finished') {
                $guest = Guest::create([
                    'name' => 'Putu Guest '.($idx + 1),
                    'email' => 'guest'.($idx + 1).'@mail.test',
                    'phone' => '08570000000'.$idx,
                    'blood_type' => $blood[($idx + 1) % 4],
                    'institution' => 'Umum',
                ]);
                Registration::createFor($event, [
                    'guest_id' => $guest->id,
                    'status' => Registration::DONATED,
                    'source' => 'onsite',
                    'donated_at' => $date.' 11:00:00',
                    'verified_by' => $admin->id,
                ]);
            }
        }
    }
}
