<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Cafe;

class CafeSeeder extends Seeder
{
    public function run(): void
    {
        $cafes = [
            [
                'name'      => 'Кафе на Баранова',
                'address'   => 'Ижевск, ул. Баранова, 87',
                'lat'       => 56.83500000,
                'lng'       => 53.20700000,
                'opens_at'  => '09:00',
                'closes_at' => '21:00',
                'phone'     => '+7 (999) 123-45-67',
                'is_active' => true,
            ],
            [
                'name'      => 'Кафе на им. Петрова',
                'address'   => 'Ижевск, ул. им. Петрова, 31',
                'lat'       => 56.84200000,
                'lng'       => 53.21500000,
                'opens_at'  => '10:00',
                'closes_at' => '22:00',
                'phone'     => '+7 (999) 123-45-68',
                'is_active' => true,
            ],
            [
                'name'      => 'Кафе на Кирова',
                'address'   => 'Ижевск, ул. Кирова, 3а',
                'lat'       => 56.84800000,
                'lng'       => 53.20000000,
                'opens_at'  => '09:00',
                'closes_at' => '20:00',
                'phone'     => '+7 (999) 123-45-69',
                'is_active' => true,
            ],
        ];

        foreach ($cafes as $cafe) {
            Cafe::updateOrCreate(
                ['address' => $cafe['address']],
                $cafe
            );
        }
    }
}
