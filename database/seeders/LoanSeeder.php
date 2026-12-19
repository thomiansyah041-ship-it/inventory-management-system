<?php

namespace Database\Seeders;

use App\Models\Loan;
use App\Models\Product;
use App\Models\Borrower;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Seeder;

class LoanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get some sample data
        $products = Product::take(3)->get();
        $borrowers = Borrower::take(3)->get();
        $locations = Location::take(2)->get();
        $user = User::first();

        if ($products->count() >= 1 && $borrowers->count() >= 1 && $locations->count() >= 1 && $user) {
            // Create some sample loans
            Loan::create([
                'product_id' => $products->first()->id,
                'borrower_id' => $borrowers->first()->id,
                'location_id' => $locations->first()->id,
                'user_id' => $user->id,
                'type' => 'out',
                'quantity' => 2,
                'condition' => 'baik',
                'notes' => 'Laptop untuk presentasi',
                'loan_date' => now()->subDays(5),
                'status' => 'active',
            ]);

            if ($products->count() >= 2 && $borrowers->count() >= 2) {
                Loan::create([
                    'product_id' => $products[1]->id,
                    'borrower_id' => $borrowers[1]->id,
                    'location_id' => $locations->first()->id,
                    'user_id' => $user->id,
                    'type' => 'out',
                    'quantity' => 1,
                    'condition' => 'baik',
                    'notes' => 'Mouse wireless untuk kerja',
                    'loan_date' => now()->subDays(2),
                    'status' => 'active',
                ]);
            }

            if ($products->count() >= 3 && $borrowers->count() >= 3) {
                Loan::create([
                    'product_id' => $products[2]->id,
                    'borrower_id' => $borrowers[2]->id,
                    'location_id' => $locations->first()->id,
                    'user_id' => $user->id,
                    'type' => 'out',
                    'quantity' => 1,
                    'condition' => 'baik',
                    'notes' => 'Keyboard untuk workstation',
                    'loan_date' => now()->subDays(1),
                    'status' => 'active',
                ]);
            }
        }
    }
}
