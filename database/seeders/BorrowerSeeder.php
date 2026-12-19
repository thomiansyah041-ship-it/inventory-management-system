<?php

namespace Database\Seeders;

use App\Models\Borrower;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BorrowerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $borrowers = [
            [
                'npp' => '2024001',
                'name' => 'Ahmad Rizki Pratama',
                'division' => 'IT Department',
                'phone' => '081234567890',
            ],
            [
                'npp' => '2024002',
                'name' => 'Siti Nurhaliza',
                'division' => 'Human Resources',
                'phone' => '081234567891',
            ],
            [
                'npp' => '2024003',
                'name' => 'Budi Santoso',
                'division' => 'Finance',
                'phone' => '081234567892',
            ],
            [
                'npp' => '2024004',
                'name' => 'Maya Sari Dewi',
                'division' => 'Marketing',
                'phone' => '081234567893',
            ],
            [
                'npp' => '2024005',
                'name' => 'Andi Wijaya',
                'division' => 'Operations',
                'phone' => '081234567894',
            ],
            [
                'npp' => '2024006',
                'name' => 'Rina Kartika',
                'division' => 'IT Department',
                'phone' => '081234567895',
            ],
            [
                'npp' => '2024007',
                'name' => 'Dedi Kurniawan',
                'division' => 'Procurement',
                'phone' => '081234567896',
            ],
            [
                'npp' => '2024008',
                'name' => 'Lestari Wulandari',
                'division' => 'Quality Assurance',
                'phone' => '081234567897',
            ],
            [
                'npp' => '2024009',
                'name' => 'Fajar Ramadhan',
                'division' => 'Security',
                'phone' => '081234567898',
            ],
            [
                'npp' => '2024010',
                'name' => 'Indira Sari',
                'division' => 'Legal',
                'phone' => '081234567899',
            ],
            [
                'npp' => '2024011',
                'name' => 'Reza Pratama',
                'division' => 'IT Department',
                'phone' => '081234567800',
            ],
            [
                'npp' => '2024012',
                'name' => 'Dewi Anggraini',
                'division' => 'Administration',
                'phone' => '081234567801',
            ],
            [
                'npp' => '2024013',
                'name' => 'Putri Maharani',
                'division' => 'Customer Service',
                'phone' => '081234567803',
            ],
            [
                'npp' => '2024014',
                'name' => 'Agus Setiawan',
                'division' => 'Maintenance',
                'phone' => '081234567804',
            ],
            [
                'npp' => '2024015',
                'name' => 'Hendra Gunawan',
                'division' => 'IT Department',
                'phone' => '081234567802',
            ],
        ];

        foreach ($borrowers as $borrower) {
            Borrower::create($borrower);
        }

        $this->command->info('✅ Borrowers seeded successfully!');
    }
}
