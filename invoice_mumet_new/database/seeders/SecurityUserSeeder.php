<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SecurityUserSeeder extends Seeder
{
    /**
     * Run the database seeder.
     */
    public function run(): void
    {
        // Get security role
        $securityRole = Role::where('name', 'security')->first();
        
        if (!$securityRole) {
            $this->command->error('Security role not found! Please run migrations first.');
            return;
        }
        
        // Check if security user already exists
        $existingUser = User::where('username', 'security')->first();
        
        if ($existingUser) {
            $this->command->info('Security user already exists.');
            return;
        }
        
        // Create security user
        User::create([
            'username' => 'security',
            'name' => 'Security Staff',
            'email' => 'security@step.com',
            'password' => Hash::make('password'),
            'role_id' => $securityRole->id,
            'company_id' => null,
        ]);
        
        $this->command->info('✅ Security user created successfully!');
        $this->command->info('   Username: security');
        $this->command->info('   Password: password');
    }
}
