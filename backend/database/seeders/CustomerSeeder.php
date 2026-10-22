<?php
/**
 * CustomerSeeder - sample customer accounts for testing.
 * Author: <your name>
 */

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    /** Create test customers (safe to run more than once). */
    public function run(): void
    {
        $customers = [
            ['name' => 'Aiman Hakim', 'email' => 'aiman@example.com', 'phone' => '0123456789',
             'shipping_address' => '12 Jalan Bangi, 43000 Kajang, Selangor'],
            ['name' => 'Nur Aisyah', 'email' => 'aisyah@example.com', 'phone' => '0198765432',
             'shipping_address' => '8 Jalan Ampang, 50450 Kuala Lumpur'],
            ['name' => 'Daniel Tan', 'email' => 'daniel@example.com', 'phone' => '0171234567',
             'shipping_address' => '25 Lorong Setia, 47100 Puchong, Selangor'],
        ];

        foreach ($customers as $customer) {
            User::updateOrCreate(
                ['email' => $customer['email']],
                $customer + ['password' => 'password123', 'role' => 'customer']
            );
        }
        
    }
}
