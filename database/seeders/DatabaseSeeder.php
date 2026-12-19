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
        $units = [
            // Ban Giám hiệu & 6 Phòng chức năng
            ['code' => 'BGH', 'name' => 'Ban Giám hiệu'],
            ['code' => 'P_TCHC', 'name' => 'Phòng Tổ chức - Hành chính'],
            ['code' => 'P_DT', 'name' => 'Phòng Đào tạo - Đảm bảo chất lượng'],
            ['code' => 'P_KHTC', 'name' => 'Phòng Kế hoạch - Tài chính'],
            ['code' => 'P_KHCN', 'name' => 'Phòng KHCN - Học liệu và Đối ngoại'],
            ['code' => 'P_QTTB', 'name' => 'Phòng Quản trị - Thiết bị'],
            ['code' => 'P_CTSV', 'name' => 'Phòng Công tác sinh viên và Truyền thông'],
            // 7 Khoa chuyên môn
            ['code' => 'K_CNTT', 'name' => 'Khoa Công nghệ thông tin'],
            ['code' => 'K_DDT', 'name' => 'Khoa Điện - Điện tử'],
            ['code' => 'K_CK', 'name' => 'Khoa Cơ khí'],
            ['code' => 'K_CKDL', 'name' => 'Khoa Cơ khí Động lực'],
            ['code' => 'K_CNNN', 'name' => 'Khoa Công nghệ Nông nghiệp'],
            ['code' => 'K_KDL', 'name' => 'Khoa Kinh doanh và Luật'],
            ['code' => 'K_SPXH', 'name' => 'Khoa Sư phạm và Xã hội nhân văn'],
            // 2 Trung tâm
            ['code' => 'TT_GDTC', 'name' => 'Trung tâm GDTC và Giáo dục Quốc phòng'],
            ['code' => 'TT_KNDMST', 'name' => 'Trung tâm Khởi nghiệp và Đổi mới sáng tạo'],
        ];

        $departments = [];
        foreach ($units as $unit) {
            $departments[$unit['code']] = Department::query()->updateOrCreate(
                ['code' => $unit['code']],
                ['name' => $unit['name'], 'is_active' => true]
            );
        }

        $password = Hash::make('password');

        User::query()->updateOrCreate(
            ['email' => 'admin@vlute.edu.vn'],
            [
                'name' => 'Quản trị hệ thống VLUTE',
                'password' => $password,
                'role' => UserRole::Admin,
                'department_id' => null,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'vanthu@vlute.edu.vn'],
            [
                'name' => 'Văn thư Trường',
                'password' => $password,
                'role' => UserRole::Clerk,
                'department_id' => $departments['P_TCHC']->id,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'truongkhoa.cntt@vlute.edu.vn'],
            [
                'name' => 'Trưởng Khoa CNTT',
                'password' => $password,
                'role' => UserRole::Leader,
                'department_id' => $departments['K_CNTT']->id,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'giangvien.cntt@vlute.edu.vn'],
            [
                'name' => 'Giảng viên Khoa CNTT',
                'password' => $password,
                'role' => UserRole::Staff,
                'department_id' => $departments['K_CNTT']->id,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'chuyenvien.dt@vlute.edu.vn'],
            [
                'name' => 'Chuyên viên Phòng Đào tạo',
                'password' => $password,
                'role' => UserRole::Staff,
                'department_id' => $departments['P_DT']->id,
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
    }
}
