<?php
namespace Database\Seeders;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('WMS_ADMIN_EMAIL'); $password = env('WMS_ADMIN_PASSWORD');
        if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL) || !is_string($password) || Str::length($password) < 12) {
            throw new \RuntimeException('Configure WMS_ADMIN_EMAIL and WMS_ADMIN_PASSWORD (at least 12 characters) before seeding.');
        }
        $admin = User::firstOrCreate(['email'=>$email], ['name'=>'Administrador','password'=>Hash::make($password),'email_verified_at'=>now()]);
        $admin->assignRole('admin');
    }
}
