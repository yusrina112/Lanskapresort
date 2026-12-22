<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\ExpenseCategory;
use App\Models\Facility;
use App\Models\Setting;
use App\Models\Siteplan;
use App\Models\User;
use App\Models\Villa;
use App\Models\VillaType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun admin didaftarkan; login tetap lewat Google dengan email ini.
        $admin = User::query()->firstOrCreate(
            ['email' => config('lanskap.admin_email')],
            ['name' => 'Admin Lanskap Resort']
        );
        if ($admin->role !== Role::Admin) {
            $admin->role = Role::Admin;
            $admin->save();
        }

        foreach ([
            'villa_name' => 'Lanskap Resort', 'contact_phone' => '',
            'booking_fee' => 10_000_000, 'dp_percent' => 50, 'dp_days' => 7, 'hold_hours' => 24,
            'markup_3_months' => 10, 'markup_6_months' => 20,
        ] as $k => $v) {
            Setting::put($k, $v);
        }

        foreach (['Operasional', 'Marketing', 'Legal & Notaris', 'Perawatan Kawasan', 'Lain-lain'] as $name) {
            ExpenseCategory::query()->firstOrCreate(['name' => $name]);
        }

        $facilities = [
            ['Infinity Swimming Pool', 'Kolam renang dengan panorama alam.'],
            ['Nature Café & Restaurant', 'Tempat bersantap dengan suasana alami.'],
            ['Waterfall Recreation', 'Area rekreasi air terjun.'],
            ['ATV Adventure', 'Petualangan menyusuri alam.'],
            ['Outdoor Gym', 'Fasilitas olahraga terbuka.'],
            ['Jalur Trekking 7 Summits Kencana 2', 'Pengalaman menjelajahi alam pegunungan.'],
            ['Family Relaxation Spots', 'Area bersantai bersama keluarga.'],
        ];
        foreach ($facilities as $i => [$name, $desc]) {
            Facility::query()->updateOrCreate(
                ['name' => $name, 'kind' => 'facility'],
                ['description' => $desc, 'sort_order' => $i]
            );
        }

        $views = [
            ['Mountain View', 'Panorama pegunungan yang sejuk dan menyegarkan.'],
            ['Lake View', 'Pemandangan danau yang menenangkan.'],
            ['City Light View', 'Gemerlap cahaya kota yang memukau pada malam hari.'],
            ['Rice Terrace View', 'Hamparan terasering sawah dari ketinggian lebih dari 1.000 mdpl.'],
        ];
        foreach ($views as $i => [$name, $desc]) {
            Facility::query()->updateOrCreate(
                ['name' => $name, 'kind' => 'view'],
                ['description' => $desc, 'sort_order' => $i]
            );
        }

        // Pakai updateOrCreate supaya cover_path PASTI terisi meski data sudah ada di DB
        $kayu = VillaType::query()->updateOrCreate(
            ['name' => 'Kayu Senja'],
            [
                'subtitle' => 'Private Pool Villa',
                'base_price' => 345_000_000,
                'sort_order' => 1,
                'cover_path' => 'image/kayusenja.png',
                'description' => 'Vila bernuansa kayu dengan suasana hangat dan alami, dilengkapi kolam renang pribadi untuk pengalaman menginap yang lebih eksklusif.',
                'specs' => [['Luas area', '5 × 10 m / 50 m²'], ['Luas bangunan', '4 × 6 m / 24 m²'], ['Kolam renang', '3 × 4 m / 12 m²']],
            ]
        );
        $nara = VillaType::query()->updateOrCreate(
            ['name' => 'Nara Cabin'],
            [
                'subtitle' => 'Jacuzzi Villa',
                'base_price' => 295_000_000,
                'sort_order' => 2,
                'cover_path' => 'image/naracabin.png',
                'description' => 'Vila bergaya kabin yang menghadirkan suasana intim dan nyaman, dilengkapi jacuzzi untuk pengalaman relaksasi yang lebih istimewa.',
                'specs' => [['Luas area', '5 × 10 m / 50 m²'], ['Luas bangunan', '4 × 6 m / 24 m²'], ['Fasilitas khas', 'Jacuzzi']],
            ]
        );
        $dome = VillaType::query()->updateOrCreate(
            ['name' => 'Dome Geodesic'],
            [
                'subtitle' => 'Nature Glamping Villa',
                'base_price' => 245_000_000,
                'sort_order' => 3,
                'cover_path' => 'image/dome.png',
                'description' => 'Vila berkonsep dome geodesic dengan arsitektur unik yang memadukan pengalaman glamping dan kenyamanan menginap di tengah alam.',
                'specs' => [['Diameter dome', '4 meter'], ['Luas area', '5 × 8 m / 40 m²'], ['Konsep', 'Nature glamping']],
            ]
        );

        // CONTOH posisi unit. Ganti dengan denah asli lewat Admin > Unit & Siteplan (upload gambar + import CSV).
        $plan = Siteplan::query()->firstOrCreate(
            ['name' => 'Siteplan Lanskap Resort'],
            ['width' => 1000, 'height' => 700]
        );
        $viewNames = array_column($views, 0);
        $i = 0;
        foreach ([['K', $kayu], ['N', $nara], ['D', $dome]] as $row => [$prefix, $type]) {
            foreach ([1, 2, 3] as $n) {
                $code = $prefix.$n;
                Villa::query()->firstOrCreate(
                    ['code' => $code],
                    [
                        'siteplan_id' => $plan->id,
                        'villa_type_id' => $type->id,
                        'name' => "{$type->name} {$code}",
                        'slug' => Str::slug("{$type->name} {$code}"),
                        'shape' => ['x' => 90 + ($n - 1) * 300, 'y' => 80 + $row * 200, 'w' => 220, 'h' => 120],
                        'view' => $viewNames[$i % 4],
                        'sort_order' => $i,
                    ]
                );
                $i++;
            }
        }
    }
}