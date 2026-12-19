<?php

use App\Enums\Role;
use App\Filament\Resources\Employees\Pages\CreateEmployee;
use App\Filament\Resources\Employees\Pages\EditEmployee;
use App\Models\Bank;
use App\Models\Employee;
use App\Models\EmployeeStatus;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = Employee::factory()->create([
        'role' => Role::Admin,
        'is_active' => true,
        'email' => 'admin@example.com',
    ]);

    $this->actingAs($this->admin);
});

it('creates an employee without nip', function (): void {
    $status = EmployeeStatus::query()->where('name', 'Tetap')->firstOrFail();

    Livewire::test(CreateEmployee::class)
        ->fillForm([
            'nip' => null,
            'email' => 'karyawan1@example.com',
            'password' => 'password123',
            'role' => Role::Employee->value,
            'is_active' => true,
            'full_name' => 'Budi Santoso',
            'employment_status_id' => $status->id,
            'whatsapp_same_as_phone' => false,
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertRedirect(route('filament.admin.resources.employees.index'));

    $employee = Employee::query()->where('email', 'karyawan1@example.com')->firstOrFail();

    expect($employee->nip)->toBeNull();
});

it('rejects duplicate nip when filled', function (): void {
    Employee::factory()->create(['nip' => 'EMP001']);

    Livewire::test(CreateEmployee::class)
        ->fillForm([
            'nip' => 'EMP001',
            'email' => 'dupe-nip@example.com',
            'password' => 'password123',
            'role' => Role::Employee->value,
            'is_active' => true,
            'full_name' => 'Duplikat NIP',
            'whatsapp_same_as_phone' => false,
        ])
        ->call('create')
        ->assertHasFormErrors(['nip' => 'unique']);
});

it('creates an employee without salary information', function (): void {
    Livewire::test(CreateEmployee::class)
        ->fillForm([
            'nip' => null,
            'email' => 'nosalary@example.com',
            'password' => 'password123',
            'role' => Role::Employee->value,
            'is_active' => true,
            'full_name' => 'Tanpa Gaji',
            'salary_type' => null,
            'salary_amount' => null,
            'whatsapp_same_as_phone' => false,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $employee = Employee::query()->where('email', 'nosalary@example.com')->firstOrFail();

    expect($employee->salary_type)->toBeNull()
        ->and($employee->salary_amount)->toBeNull();
});

it('creates an employee using a bank from master data', function (): void {
    $bank = Bank::query()->create(['name' => 'BCA', 'is_active' => true]);

    Livewire::test(CreateEmployee::class)
        ->fillForm([
            'email' => 'bank@example.com',
            'password' => 'password123',
            'role' => Role::Employee->value,
            'is_active' => true,
            'full_name' => 'Pakai Bank',
            'bank_id' => $bank->id,
            'whatsapp_same_as_phone' => false,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $employee = Employee::query()->where('email', 'bank@example.com')->firstOrFail();

    expect($employee->bank_id)->toBe($bank->id)
        ->and($employee->bank?->name)->toBe('BCA');
});

it('rejects duplicate bank names', function (): void {
    Bank::query()->create(['name' => 'BRI', 'is_active' => true]);

    expect(fn () => Bank::query()->create(['name' => 'BRI', 'is_active' => true]))
        ->toThrow(QueryException::class);
});

it('uses employee status from master data', function (): void {
    $status = EmployeeStatus::query()->where('name', 'Kontrak')->firstOrFail();

    Livewire::test(CreateEmployee::class)
        ->fillForm([
            'email' => 'status@example.com',
            'password' => 'password123',
            'role' => Role::Employee->value,
            'is_active' => true,
            'full_name' => 'Status Master',
            'employment_status_id' => $status->id,
            'whatsapp_same_as_phone' => false,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $employee = Employee::query()->where('email', 'status@example.com')->firstOrFail();

    expect($employee->employment_status_id)->toBe($status->id)
        ->and($employee->employeeStatus?->name)->toBe('Kontrak');
});

it('rejects duplicate employee status names', function (): void {
    expect(fn () => EmployeeStatus::query()->create(['name' => 'Probation', 'is_active' => true, 'sort_order' => 99]))
        ->toThrow(QueryException::class);
});

it('stores a different whatsapp number when it is not the same as phone', function (): void {
    Livewire::test(CreateEmployee::class)
        ->fillForm([
            'email' => 'beda-wa@example.com',
            'password' => 'password123',
            'role' => Role::Employee->value,
            'is_active' => true,
            'full_name' => 'Beda WA',
            'phone' => '081234567890',
            'whatsapp_same_as_phone' => false,
            'whatsapp_number' => '089999999999',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $employee = Employee::query()->where('email', 'beda-wa@example.com')->firstOrFail();

    expect($employee->phone)->toBe('081234567890')
        ->and($employee->whatsapp_same_as_phone)->toBeFalse()
        ->and($employee->whatsapp_number)->toBe('089999999999');
});

it('uses phone number as whatsapp when checkbox is enabled', function (): void {
    Livewire::test(CreateEmployee::class)
        ->fillForm([
            'email' => 'same-wa@example.com',
            'password' => 'password123',
            'role' => Role::Employee->value,
            'is_active' => true,
            'full_name' => 'WA Sama',
            'phone' => '081200000000',
            'whatsapp_same_as_phone' => true,
            'whatsapp_number' => 'harus-tertimpa',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $employee = Employee::query()->where('email', 'same-wa@example.com')->firstOrFail();

    expect($employee->whatsapp_same_as_phone)->toBeTrue()
        ->and($employee->whatsapp_number)->toBe('081200000000');
});

it('does not break contact data when editing an employee', function (): void {
    $employee = Employee::factory()->create([
        'email' => 'edit@example.com',
        'phone' => '081211112222',
        'whatsapp_same_as_phone' => false,
        'whatsapp_number' => '085233334444',
        'password' => Hash::make('password123'),
    ]);

    Livewire::test(EditEmployee::class, ['record' => $employee->getKey()])
        ->fillForm([
            'full_name' => 'Nama Diubah',
            'phone' => '081211112222',
            'whatsapp_same_as_phone' => false,
            'whatsapp_number' => '085233334444',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $employee->refresh();

    expect($employee->full_name)->toBe('Nama Diubah')
        ->and($employee->phone)->toBe('081211112222')
        ->and($employee->whatsapp_number)->toBe('085233334444')
        ->and($employee->whatsapp_same_as_phone)->toBeFalse();
});

it('redirects to employee index after create', function (): void {
    Livewire::test(CreateEmployee::class)
        ->fillForm([
            'email' => 'redirect@example.com',
            'password' => 'password123',
            'role' => Role::Employee->value,
            'is_active' => true,
            'full_name' => 'Redirect Test',
            'whatsapp_same_as_phone' => false,
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertRedirect(route('filament.admin.resources.employees.index'));
});
