<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $vanThu = Department::query()->updateOrCreate(
            ['code' => 'VAN_THU'],
            ['name' => 'Phòng Văn thư - Hành chính', 'is_active' => true]
        );

        $cntt = Department::query()->updateOrCreate(
            ['code' => 'P_CNTT'],
            ['name' => 'Phòng Công nghệ thông tin', 'is_active' => true]
        );

        $hcns = Department::query()->updateOrCreate(
            ['code' => 'P_HCNS'],
            ['name' => 'Phòng Hành chính Nhân sự', 'is_active' => true]
        );

        $password = Hash::make('password');

        User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Quản trị viên Hệ thống',
                'password' => $password,
                'role' => UserRole::Admin,
                'department_id' => null,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'clerk@example.com'],
            [
                'name' => 'Văn thư Cơ quan',
                'password' => $password,
                'role' => UserRole::Clerk,
                'department_id' => $vanThu->id,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'leader.cntt@example.com'],
            [
                'name' => 'Lãnh đạo Phòng CNTT',
                'password' => $password,
                'role' => UserRole::Leader,
                'department_id' => $cntt->id,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'staff.cntt@example.com'],
            [
                'name' => 'Chuyên viên CNTT',
                'password' => $password,
                'role' => UserRole::Staff,
                'department_id' => $cntt->id,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'staff.hcns@example.com'],
            [
                'name' => 'Chuyên viên HCNS',
                'password' => $password,
                'role' => UserRole::Staff,
                'department_id' => $hcns->id,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
