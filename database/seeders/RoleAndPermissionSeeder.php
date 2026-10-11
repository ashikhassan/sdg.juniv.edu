<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Define permissions
        $permissions = [
            'manage users',
            'moderate activities',
            'publish activities',
            'create activities',
            'edit activities',
            'delete activities',
            'moderate events',
            'publish events',
            'create events',
            'edit events',
            'delete events',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Roles
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $moderatorRole = Role::firstOrCreate(['name' => 'moderator']);
        $userRole = Role::firstOrCreate(['name' => 'user']);

        $adminRole->syncPermissions(Permission::all());
        $moderatorRole->syncPermissions([
            'moderate activities',
            'publish activities',
            'create activities',
            'edit activities',
            'moderate events',
            'publish events',
            'create events',
            'edit events',
        ]);
        $userRole->syncPermissions([
            'create activities',
            'create events',
        ]);

        // Default Admin User
        $admin = User::firstOrCreate(
            ['email' => 'admin@juniv.edu'],
            [
                'name' => 'System Admin',
                'password' => 'password',
                'status' => User::STATUS_ACTIVE,
            ]
        );
        $admin->status = User::STATUS_ACTIVE;
        $admin->save();
        $admin->syncRoles(['admin']);

        // Default Moderator User
        $moderator = User::firstOrCreate(
            ['email' => 'moderator@juniv.edu'],
            [
                'name' => 'Sustainability Moderator',
                'password' => 'password',
                'status' => User::STATUS_ACTIVE,
            ]
        );
        $moderator->status = User::STATUS_ACTIVE;
        $moderator->save();
        $moderator->syncRoles(['moderator']);

        // Default Regular User
        $regularUser = User::firstOrCreate(
            ['email' => 'user@juniv.edu'],
            [
                'name' => 'Faculty Contributor',
                'password' => 'password',
                'status' => User::STATUS_ACTIVE,
            ]
        );
        $regularUser->status = User::STATUS_ACTIVE;
        $regularUser->save();
        $regularUser->syncRoles(['user']);

        // Default Pending User
        $pendingUser = User::firstOrCreate(
            ['email' => 'pending@juniv.edu'],
            [
                'name' => 'New Researcher',
                'password' => 'password',
                'status' => User::STATUS_PENDING,
            ]
        );
        $pendingUser->status = User::STATUS_PENDING;
        $pendingUser->save();
        $pendingUser->syncRoles(['user']);
    }
}
