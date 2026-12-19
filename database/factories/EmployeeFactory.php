<?php

namespace Database\Factories;

use App\Enums\AttendanceMode;
use App\Enums\EmploymentStatus;
use App\Enums\Role;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'nip' => fake()->unique()->numerify('EMP####'),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => Role::Employee,
            'is_active' => true,
            'is_approver' => false,
            'full_name' => fake()->name(),
            'employment_status' => EmploymentStatus::Permanent,
            'attendance_mode' => AttendanceMode::Wfo,
            'annual_leave_quota' => 12,
            'salary_type' => null,
            'salary_amount' => null,
            'whatsapp_same_as_phone' => false,
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => Role::Admin,
        ]);
    }

    public function withoutNip(): static
    {
        return $this->state(fn (array $attributes): array => [
            'nip' => null,
        ]);
    }
}
