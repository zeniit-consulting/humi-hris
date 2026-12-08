<?php

namespace Tests\Feature\Hris;

use App\Jobs\SendEmployeeInvitationWebhook;
use App\Jobs\SendEmployeePortalInvitation;
use App\Models\CompanySetting;
use App\Models\Division;
use App\Models\Employee;
use App\Models\EmployeeAllowance;
use App\Models\EmployeeBankAccount;
use App\Models\EmployeeDocument;
use App\Models\Position;
use App\Models\SubCompany;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class EmployeeManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_users_can_visit_employee_management_page()
    {
        $this->withoutVite();

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('hris.employees.index'));

        $response->assertOk();
    }

    public function test_employee_management_page_excludes_resigned_employees(): void
    {
        $this->withoutVite();

        $user = User::factory()->create(['email_verified_at' => now()]);

        Employee::factory()->create([
            'user_id' => $user->id,
            'first_name' => 'Karyawan Aktif',
            'last_name' => null,
            'employment_status' => 'active',
            'is_active' => true,
        ]);
        Employee::factory()->create([
            'user_id' => $user->id,
            'first_name' => 'Karyawan Resign',
            'last_name' => null,
            'employment_status' => 'resigned',
            'is_active' => false,
        ]);

        $this->actingAs($user)
            ->get(route('hris.employees.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('employeeList', 'active')
                ->has('employees.data', 1)
                ->where('employees.data.0.full_name', 'Karyawan Aktif')
                ->where('stats.employees_total', 1)
                ->where('stats.employees_active', 1)
            );
    }

    public function test_resigned_employee_page_only_lists_resigned_employees(): void
    {
        $this->withoutVite();

        $user = User::factory()->create(['email_verified_at' => now()]);

        Employee::factory()->create([
            'user_id' => $user->id,
            'first_name' => 'Karyawan Aktif',
            'last_name' => null,
            'employment_status' => 'active',
            'is_active' => true,
        ]);
        Employee::factory()->create([
            'user_id' => $user->id,
            'first_name' => 'Karyawan Resign',
            'last_name' => null,
            'employment_status' => 'resigned',
            'is_active' => false,
        ]);

        $this->actingAs($user)
            ->get(route('hris.employees.resigned'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('hris/employees/index')
                ->where('employeeList', 'resigned')
                ->has('employees.data', 1)
                ->where('employees.data.0.full_name', 'Karyawan Resign')
            );
    }

    public function test_employee_management_page_keeps_inactive_employees_not_yet_offboarded(): void
    {
        $this->withoutVite();

        $user = User::factory()->create(['email_verified_at' => now()]);

        Employee::factory()->create([
            'user_id' => $user->id,
            'first_name' => 'Karyawan Aktif',
            'last_name' => null,
            'employment_status' => 'active',
            'is_active' => true,
        ]);
        Employee::factory()->create([
            'user_id' => $user->id,
            'first_name' => 'Karyawan Nonaktif',
            'last_name' => null,
            'employment_status' => 'active',
            'is_active' => false,
            'offboarded_at' => null,
        ]);
        Employee::factory()->create([
            'user_id' => $user->id,
            'first_name' => 'Karyawan Resign',
            'last_name' => null,
            'employment_status' => 'resigned',
            'is_active' => false,
        ]);

        $this->actingAs($user)
            ->get(route('hris.employees.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('employeeList', 'active')
                ->has('employees.data', 2)
                ->where('stats.employees_total', 2)
                ->where('stats.employees_active', 1)
            );

        $this->actingAs($user)
            ->get(route('hris.employees.resigned'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('employeeList', 'resigned')
                ->has('employees.data', 1)
                ->where('employees.data.0.full_name', 'Karyawan Resign')
            );
    }

    public function test_employee_table_can_be_sorted_by_name_descending(): void
    {
        $this->withoutVite();

        $user = User::factory()->create(['email_verified_at' => now()]);
        $alphaDivision = Division::factory()->create([
            'user_id' => $user->id,
            'name' => 'Alpha',
        ]);
        $zuluDivision = Division::factory()->create([
            'user_id' => $user->id,
            'name' => 'Zulu',
        ]);

        Employee::factory()->create([
            'user_id' => $user->id,
            'division_id' => $zuluDivision->id,
            'first_name' => 'Andi',
            'last_name' => null,
        ]);
        Employee::factory()->create([
            'user_id' => $user->id,
            'division_id' => $alphaDivision->id,
            'first_name' => 'Zahra',
            'last_name' => null,
        ]);

        $this->actingAs($user)
            ->get(route('hris.employees.index', [
                'sort' => 'name',
                'direction' => 'desc',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.sort', 'name')
                ->where('filters.direction', 'desc')
                ->where('employees.data.0.full_name', 'Zahra')
                ->where('employees.data.1.full_name', 'Andi')
            );

        $this->actingAs($user)
            ->get(route('hris.employees.index', [
                'sort' => 'division',
                'direction' => 'desc',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('employees.data.0.full_name', 'Andi')
                ->where('employees.data.1.full_name', 'Zahra')
            );
    }

    public function test_employee_table_can_be_sorted_by_age_and_includes_formatted_age(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        Employee::factory()->create([
            'user_id' => $user->id,
            'first_name' => 'Senior',
            'last_name' => 'Worker',
            'birth_date' => '1980-01-15',
        ]);

        Employee::factory()->create([
            'user_id' => $user->id,
            'first_name' => 'Junior',
            'last_name' => 'Worker',
            'birth_date' => '2002-06-20',
        ]);

        // Ascending age: youngest first (Junior), then older (Senior)
        $this->actingAs($user)
            ->get(route('hris.employees.index', [
                'sort' => 'age',
                'direction' => 'asc',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.sort', 'age')
                ->where('filters.direction', 'asc')
                ->where('employees.data.0.full_name', 'Junior Worker')
                ->where('employees.data.0.age_formatted', function ($value) {
                    return str_ends_with($value, ' tahun');
                })
                ->where('employees.data.1.full_name', 'Senior Worker')
                ->where('employees.data.1.age_formatted', function ($value) {
                    return str_ends_with($value, ' tahun');
                })
            );

        // Descending age: oldest first (Senior), then younger (Junior)
        $this->actingAs($user)
            ->get(route('hris.employees.index', [
                'sort' => 'age',
                'direction' => 'desc',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.sort', 'age')
                ->where('filters.direction', 'desc')
                ->where('employees.data.0.full_name', 'Senior Worker')
                ->where('employees.data.1.full_name', 'Junior Worker')
            );
    }

    public function test_employee_code_is_generated_from_position_division_sequence_and_hire_date()
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $division = Division::factory()->create([
            'user_id' => $user->id,
            'code' => 'HR',
        ]);
        $position = Position::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'code' => 'CL',
            'level' => '3',
        ]);

        $response = $this->actingAs($user)->post(route('hris.employees.store'), [
            'full_name' => 'Dio Manuaba',
            'email' => 'dio@example.com',
            'phone' => '08123456789',
            'gender' => 'male',
            'birth_date' => '1998-05-20',
            'hire_date' => '2026-03-01',
            'employment_status' => 'active',
            'employment_type' => 'permanent',
            'pph21_method' => 'gross',
            'pph21_rate' => '5',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'base_salary' => '5.000.000',
            'is_active' => true,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('employees', [
            'employee_code' => 'CL0010326',
            'user_id' => $user->id,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'base_salary' => '5000000.00',
            'pph21_method' => 'gross',
            'pph21_rate' => '5.00',
        ]);

        $portalUser = User::query()
            ->where('parent_user_id', $user->id)
            ->where('email', 'dio@example.com')
            ->first();

        $this->assertNull($portalUser);
    }

    public function test_admin_can_store_and_update_employee_birth_place(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $division = Division::factory()->create(['user_id' => $user->id]);
        $position = Position::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'level' => '3',
        ]);

        $payload = [
            'full_name' => 'Ayu Lestari',
            'birth_place' => 'Makassar',
            'timezone' => 'Asia/Makassar',
            'birth_date' => '1998-05-20',
            'hire_date' => '2026-03-01',
            'employment_status' => 'active',
            'employment_type' => 'PKWTT',
            'pph21_method' => 'gross',
            'pph21_rate' => '0',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'is_active' => true,
        ];

        $this->actingAs($user)
            ->post(route('hris.employees.store'), $payload)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $employee = Employee::query()->where('first_name', 'Ayu Lestari')->firstOrFail();
        $this->assertSame('Makassar', $employee->birth_place);
        $this->assertSame('Asia/Makassar', $employee->timezone);

        $this->actingAs($user)
            ->put(route('hris.employees.update', $employee), [
                ...$payload,
                'employee_code' => $employee->employee_code,
                'birth_place' => 'Gowa',
                'timezone' => 'Asia/Jakarta',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'birth_place' => 'Gowa',
            'timezone' => 'Asia/Jakarta',
        ]);
    }

    public function test_employee_code_can_be_filled_manually_when_creating_employee(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $division = Division::factory()->create([
            'user_id' => $user->id,
            'code' => 'HR',
        ]);

        $position = Position::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'code' => 'CL',
            'level' => '3',
        ]);

        $response = $this->actingAs($user)->post(route('hris.employees.store'), [
            'employee_code' => 'nik-001',
            'full_name' => 'Dio Manuaba',
            'email' => 'manual-code@example.com',
            'phone' => '08123456789',
            'gender' => 'male',
            'birth_date' => '1998-05-20',
            'hire_date' => '2026-03-01',
            'employment_status' => 'active',
            'employment_type' => 'PKWTT',
            'pph21_method' => 'gross',
            'pph21_rate' => '5',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'base_salary' => '5.000.000',
            'is_active' => true,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('employees', [
            'user_id' => $user->id,
            'employee_code' => 'NIK-001',
            'email' => 'manual-code@example.com',
        ]);
    }

    public function test_employee_wizard_stores_multiple_fixed_allowances(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $division = Division::factory()->create(['user_id' => $user->id]);
        $position = Position::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'level' => '3',
        ]);

        $this->actingAs($user)->post(route('hris.employees.store'), [
            'employee_code' => 'FIXED-001',
            'full_name' => 'Karyawan Tunjangan Tetap',
            'hire_date' => '2026-07-01',
            'employment_status' => 'active',
            'employment_type' => 'PKWTT',
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'is_active' => true,
            'fixed_allowances' => [
                ['name' => 'Tunjangan Jabatan', 'amount' => '1.500.000'],
                ['name' => 'Tunjangan Transport', 'amount' => '750.000'],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $employee = Employee::query()->where('employee_code', 'FIXED-001')->firstOrFail();

        $this->assertDatabaseHas('employee_allowances', [
            'employee_id' => $employee->id,
            'name' => 'Tunjangan Jabatan',
            'amount' => 1_500_000,
            'is_active' => true,
            'effective_end_date' => null,
        ]);
        $this->assertDatabaseHas('employee_allowances', [
            'employee_id' => $employee->id,
            'name' => 'Tunjangan Transport',
            'amount' => 750_000,
            'is_active' => true,
            'effective_end_date' => null,
        ]);

        $this->actingAs($user)->put(route('hris.employees.update', $employee), [
            'employee_code' => $employee->employee_code,
            'full_name' => $employee->full_name,
            'hire_date' => '2026-07-01',
            'employment_status' => 'active',
            'employment_type' => 'PKWTT',
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'is_active' => true,
            'fixed_allowances' => [
                ['name' => 'Tunjangan Komunikasi', 'amount' => '300.000'],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('employee_allowances', [
            'employee_id' => $employee->id,
            'name' => 'Tunjangan Jabatan',
        ]);
        $this->assertDatabaseHas('employee_allowances', [
            'employee_id' => $employee->id,
            'name' => 'Tunjangan Komunikasi',
            'amount' => 300_000,
        ]);
    }

    public function test_admin_can_mark_employee_as_wfa(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $division = Division::factory()->create(['user_id' => $user->id]);
        $position = Position::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'level' => '3',
        ]);

        $this->actingAs($user)->post(route('hris.employees.store'), [
            'employee_code' => 'WFA-001',
            'full_name' => 'Karyawan WFA',
            'email' => 'wfa@example.com',
            'hire_date' => '2026-07-16',
            'employment_status' => 'active',
            'employment_type' => 'PKWTT',
            'pph21_method' => 'gross',
            'pph21_rate' => '0',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'is_wfa' => true,
            'is_active' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('employees', [
            'user_id' => $user->id,
            'employee_code' => 'WFA-001',
            'is_wfa' => true,
        ]);
    }

    public function test_employee_code_can_be_updated_manually(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $division = Division::factory()->create([
            'user_id' => $user->id,
        ]);

        $position = Position::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'level' => '3',
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_code' => 'EMP-001',
            'first_name' => 'Dio Manuaba',
            'last_name' => null,
            'hire_date' => '2026-03-01',
            'employment_status' => 'active',
            'employment_type' => 'PKWTT',
            'pph21_method' => 'gross',
            'pph21_rate' => '5',
        ]);

        $response = $this->actingAs($user)->put(route('hris.employees.update', $employee), [
            'employee_code' => 'nik-002',
            'full_name' => 'Dio Manuaba',
            'email' => $employee->email,
            'phone' => $employee->phone,
            'gender' => $employee->gender,
            'birth_date' => $employee->birth_date?->format('Y-m-d'),
            'last_education' => $employee->last_education,
            'marital_status' => $employee->marital_status,
            'children_count' => $employee->children_count,
            'hire_date' => '2026-03-01',
            'employment_status' => 'active',
            'employment_type' => 'PKWTT',
            'pph21_method' => 'gross',
            'pph21_rate' => '5',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'base_salary' => $employee->base_salary,
            'is_active' => true,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'employee_code' => 'NIK-002',
        ]);
    }

    public function test_sub_user_only_sees_employees_from_linked_sub_companies(): void
    {
        $this->withoutVite();

        $owner = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $subUser = User::factory()->create([
            'parent_user_id' => $owner->id,
            'role' => 'staff',
            'email_verified_at' => now(),
        ]);

        $division = Division::factory()->create([
            'user_id' => $owner->id,
        ]);

        $position = Position::factory()->create([
            'user_id' => $owner->id,
            'division_id' => $division->id,
            'level' => '3',
        ]);

        $linkedCompany = SubCompany::query()->create([
            'user_id' => $owner->id,
            'code' => 'SUB-A',
            'name' => 'Sub A',
        ]);

        $unlinkedCompany = SubCompany::query()->create([
            'user_id' => $owner->id,
            'code' => 'SUB-B',
            'name' => 'Sub B',
        ]);

        $subUser->clientSubCompanies()->attach($linkedCompany->id);

        Employee::factory()->create([
            'user_id' => $owner->id,
            'created_by_user_id' => $owner->id,
            'sub_company_id' => null,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_code' => 'EMP-MASTER',
            'first_name' => 'Master',
            'last_name' => 'Employee',
        ]);

        $subEmployee = Employee::factory()->create([
            'user_id' => $owner->id,
            'created_by_user_id' => $owner->id,
            'sub_company_id' => $linkedCompany->id,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_code' => 'EMP-SUB',
            'first_name' => 'Sub',
            'last_name' => 'Employee',
        ]);

        Employee::factory()->create([
            'user_id' => $owner->id,
            'created_by_user_id' => $subUser->id,
            'sub_company_id' => $unlinkedCompany->id,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_code' => 'EMP-OTHER',
            'first_name' => 'Other',
            'last_name' => 'Company',
        ]);

        $this->actingAs($subUser)
            ->get(route('hris.employees.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('hris/employees/index')
                ->where('employees.data.0.id', $subEmployee->id)
                ->where('employees.data.0.employee_code', 'EMP-SUB')
                ->where('subCompanyOptions.0.id', $linkedCompany->id)
                ->has('subCompanyOptions', 1)
                ->has('employees.data', 1)
            );
    }

    public function test_sub_user_created_employee_is_marked_with_creator(): void
    {
        $owner = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $subUser = User::factory()->create([
            'parent_user_id' => $owner->id,
            'role' => 'staff',
            'email_verified_at' => now(),
        ]);

        $division = Division::factory()->create([
            'user_id' => $owner->id,
            'code' => 'HR',
        ]);

        $position = Position::factory()->create([
            'user_id' => $owner->id,
            'division_id' => $division->id,
            'code' => 'ST',
            'level' => '3',
        ]);

        $subCompany = SubCompany::query()->create([
            'user_id' => $owner->id,
            'code' => 'SUB-A',
            'name' => 'Sub A',
        ]);

        $subUser->clientSubCompanies()->attach($subCompany->id);

        $this->actingAs($subUser)->post(route('hris.employees.store'), [
            'full_name' => 'Sub User Employee',
            'email' => 'sub-employee@example.com',
            'phone' => '08123456780',
            'gender' => 'male',
            'birth_date' => '1998-05-20',
            'hire_date' => '2026-03-01',
            'employment_status' => 'active',
            'employment_type' => 'PKWTT',
            'pph21_method' => 'gross',
            'pph21_rate' => '5',
            'division_id' => $division->id,
            'sub_company_id' => $subCompany->id,
            'position_id' => $position->id,
            'base_salary' => '5000000',
            'is_active' => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('employees', [
            'user_id' => $owner->id,
            'created_by_user_id' => $subUser->id,
            'sub_company_id' => $subCompany->id,
            'email' => 'sub-employee@example.com',
        ]);
    }

    public function test_sub_user_with_one_scope_can_create_employee_without_sub_company_payload(): void
    {
        $owner = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $subUser = User::factory()->create([
            'parent_user_id' => $owner->id,
            'role' => 'staff',
            'email_verified_at' => now(),
        ]);

        $division = Division::factory()->create([
            'user_id' => $owner->id,
            'code' => 'HR',
        ]);

        $position = Position::factory()->create([
            'user_id' => $owner->id,
            'division_id' => $division->id,
            'code' => 'ST',
            'level' => '3',
        ]);

        $subCompany = SubCompany::query()->create([
            'user_id' => $owner->id,
            'code' => 'SUB-A',
            'name' => 'Sub A',
        ]);

        $subUser->clientSubCompanies()->attach($subCompany->id);

        $this->actingAs($subUser)->post(route('hris.employees.store'), [
            'full_name' => 'Scoped Employee',
            'email' => 'scoped-employee@example.com',
            'phone' => '08123456780',
            'gender' => 'male',
            'birth_date' => '1998-05-20',
            'hire_date' => '2026-03-01',
            'employment_status' => 'active',
            'employment_type' => 'PKWTT',
            'pph21_method' => 'gross',
            'pph21_rate' => '5',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'base_salary' => '5000000',
            'is_active' => true,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('employees', [
            'user_id' => $owner->id,
            'created_by_user_id' => $subUser->id,
            'sub_company_id' => $subCompany->id,
            'email' => 'scoped-employee@example.com',
        ]);
    }

    public function test_admin_can_activate_portal_user_for_employee(): void
    {
        Queue::fake();
        Mail::fake();
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $division = Division::factory()->create([
            'user_id' => $user->id,
            'code' => 'HR',
        ]);

        $position = Position::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'code' => 'CL',
            'level' => '3',
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'first_name' => 'Dio Manuaba',
            'email' => 'dio@example.com',
            'phone' => '08123456789',
        ]);

        $response = $this->actingAs($user)
            ->post(route('hris.employees.activate-user', $employee));

        $response->assertRedirect();

        $portalUser = User::query()
            ->where('parent_user_id', $user->id)
            ->where('email', 'dio@example.com')
            ->first();

        $this->assertNotNull($portalUser);
        $this->assertSame('user', $portalUser->role);
        $this->assertTrue($portalUser->requires_password_change);
        $this->assertTrue(Hash::check('628123456789', $portalUser->password));
        $this->assertNull($portalUser->email_verified_at);
        $this->assertNull($portalUser->email_otp_code);
        Queue::assertPushed(SendEmployeeInvitationWebhook::class);
        Mail::assertNothingSent();
    }

    public function test_employee_portal_invitation_is_queued_on_the_emails_queue(): void
    {
        Queue::fake();
        Mail::fake();

        $user = User::factory()->create([
            'email_verified_at' => now(),
            'company_name' => 'Fallback Company Name',
        ]);
        CompanySetting::query()->create([
            'user_id' => $user->id,
            'name' => 'Humi Test Company',
        ]);
        $division = Division::factory()->create([
            'user_id' => $user->id,
            'name' => 'Operations',
        ]);
        $position = Position::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'name' => 'Supervisor',
        ]);
        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_code' => 'EMP-N8N-01',
            'first_name' => 'N8N Employee',
            'last_name' => null,
            'email' => 'n8n-invitation@example.com',
            'phone' => '08123456789',
        ]);

        $this->actingAs($user)
            ->post(route('hris.employees.invite-user', $employee))
            ->assertRedirect()
            ->assertSessionHas('success');

        Queue::assertPushed(
            SendEmployeeInvitationWebhook::class,
            fn (SendEmployeeInvitationWebhook $job): bool => $job->queue === 'emails'
                && $job->payload === [
                    'employee_id' => 'EMP-N8N-01',
                    'company_name' => 'Humi Test Company',
                    'name' => 'N8N Employee',
                    'division' => 'Operations',
                    'position' => 'Supervisor',
                    'email' => 'n8n-invitation@example.com',
                    'phone' => '628123456789',
                    'username' => 'EMP-N8N-01',
                    'temporary_password' => '628123456789',
                    'login_url' => route('portal.login'),
                ],
        );
        Queue::assertNotPushed(SendEmployeePortalInvitation::class);
        Mail::assertNothingSent();
    }

    public function test_admin_can_activate_portal_user_using_employee_email_without_phone(): void
    {
        Queue::fake();
        Mail::fake();
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'email' => 'email-only@example.com',
            'phone' => null,
        ]);

        $this->actingAs($user)
            ->post(route('hris.employees.activate-user', $employee))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'parent_user_id' => $user->id,
            'email' => 'email-only@example.com',
            'phone' => null,
        ]);
        Queue::assertPushed(SendEmployeeInvitationWebhook::class);
        Mail::assertNothingSent();
    }

    public function test_admin_can_offboard_employee(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $division = Division::factory()->create([
            'user_id' => $user->id,
        ]);

        $position = Position::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'level' => '3',
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'email' => 'offboarded@example.com',
            'phone' => '628123456789',
            'hire_date' => '2026-01-01',
            'employment_status' => 'active',
            'is_active' => true,
        ]);

        $directReport = Employee::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'manager_id' => $employee->id,
        ]);

        $portalUser = User::factory()->create([
            'parent_user_id' => $user->id,
            'role' => 'user',
            'email' => 'offboarded@example.com',
            'phone' => '628123456789',
            'remember_token' => 'active-portal-session',
            'suspended_at' => null,
        ]);
        $portalUser->createToken('offboarding-test');
        DB::table('sessions')->insert([
            'id' => 'offboarding-portal-session',
            'user_id' => $portalUser->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => 'test-session',
            'last_activity' => now()->timestamp,
        ]);

        $response = $this->actingAs($user)
            ->from(route('hris.employees.index'))
            ->post(route('hris.employees.offboard', $employee), [
                'offboarded_at' => '2026-06-02',
                'offboarding_reason' => 'contract_ended',
                'offboarding_notes' => 'Serah terima aset selesai.',
            ]);

        $response
            ->assertRedirect(route('hris.employees.index'))
            ->assertSessionHas('success');

        $employee->refresh();

        $this->assertSame('resigned', $employee->employment_status);
        $this->assertFalse($employee->is_active);
        $this->assertSame('2026-06-02', $employee->offboarded_at?->format('Y-m-d'));
        $this->assertSame('contract_ended', $employee->offboarding_reason);
        $this->assertSame('Serah terima aset selesai.', $employee->offboarding_notes);

        $this->assertDatabaseHas('employee_employment_histories', [
            'employee_id' => $employee->id,
            'event_type' => 'status_change',
            'effective_date' => '2026-06-02 00:00:00',
            'old_status' => 'active',
            'new_status' => 'resigned',
            'notes' => 'Serah terima aset selesai.',
            'created_by_user_id' => $user->id,
        ]);

        $this->assertDatabaseHas('employees', [
            'id' => $directReport->id,
            'manager_id' => null,
        ]);

        $this->assertNotNull($portalUser->fresh()->suspended_at);
        $this->assertSame($user->id, $portalUser->fresh()->suspended_by);
        $this->assertNull($portalUser->fresh()->remember_token);
        $this->assertDatabaseMissing('sessions', ['user_id' => $portalUser->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $portalUser->id]);

        $this->actingAs($portalUser->fresh())
            ->get(route('portal.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Akun Anda sudah tidak aktif. Hubungi admin perusahaan untuk bantuan.');

        Auth::guard('web')->logout();
        $this->flushSession();

        $this->from(route('login'))
            ->post(route('login'), [
                'email' => $portalUser->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->from(route('portal.login'))
            ->post(route('portal.login.authenticate'), [
                'employee_code' => $employee->employee_code,
                'phone' => $employee->phone,
            ])
            ->assertRedirect(route('portal.login'))
            ->assertSessionHasErrors('employee_code');
    }

    public function test_admin_can_schedule_future_offboarding_and_employee_remains_active(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $division = Division::factory()->create([
            'user_id' => $user->id,
        ]);

        $position = Position::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'level' => '3',
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'hire_date' => '2026-01-01',
            'employment_status' => 'active',
            'is_active' => true,
        ]);

        $futureDate = now()->addDays(14)->toDateString();

        $response = $this->actingAs($user)
            ->from(route('hris.employees.index'))
            ->post(route('hris.employees.offboard', $employee), [
                'offboarded_at' => $futureDate,
                'offboarding_reason' => 'resigned',
                'offboarding_notes' => '1 month notice period',
            ]);

        $response
            ->assertRedirect(route('hris.employees.index'))
            ->assertSessionHas('success');

        $employee->refresh();

        // Employee remains active until offboarded_at arrives
        $this->assertTrue($employee->is_active);
        $this->assertSame('active', $employee->employment_status);
        $this->assertSame($futureDate, $employee->offboarded_at?->format('Y-m-d'));
        $this->assertSame('resigned', $employee->offboarding_reason);
        $this->assertSame('1 month notice period', $employee->offboarding_notes);
        $this->assertTrue($employee->isOffboardScheduled());

        $this->assertDatabaseHas('employee_employment_histories', [
            'employee_id' => $employee->id,
            'event_type' => 'offboarding_scheduled',
            'effective_date' => $futureDate.' 00:00:00',
            'created_by_user_id' => $user->id,
        ]);
    }

    public function test_admin_can_cancel_scheduled_offboarding(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $division = Division::factory()->create([
            'user_id' => $user->id,
        ]);

        $position = Position::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'level' => '3',
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'hire_date' => '2026-01-01',
            'employment_status' => 'active',
            'is_active' => true,
            'offboarded_at' => now()->addDays(14)->toDateString(),
            'offboarding_reason' => 'resigned',
            'offboarding_notes' => 'Notice period',
        ]);

        $response = $this->actingAs($user)
            ->from(route('hris.employees.index'))
            ->delete(route('hris.employees.cancel-offboard', $employee));

        $response
            ->assertRedirect(route('hris.employees.index'))
            ->assertSessionHas('success');

        $employee->refresh();

        $this->assertNull($employee->offboarded_at);
        $this->assertNull($employee->offboarding_reason);
        $this->assertNull($employee->offboarding_notes);
        $this->assertTrue($employee->is_active);
        $this->assertFalse($employee->isOffboardScheduled());

        $this->assertDatabaseHas('employee_employment_histories', [
            'employee_id' => $employee->id,
            'event_type' => 'offboarding_cancelled',
            'created_by_user_id' => $user->id,
        ]);
    }

    public function test_admin_can_rehire_offboarded_employee(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $division = Division::factory()->create([
            'user_id' => $user->id,
        ]);

        $position = Position::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'level' => '3',
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'email' => 'rehire@example.com',
            'phone' => '628123456788',
            'hire_date' => '2026-01-01',
            'employment_status' => 'resigned',
            'employment_type' => 'PKWTT',
            'is_active' => false,
            'offboarded_at' => '2026-06-02',
            'offboarding_reason' => 'resigned',
            'offboarding_notes' => 'Alasan pribadi',
        ]);

        $portalUser = User::factory()->create([
            'parent_user_id' => $user->id,
            'role' => 'user',
            'email' => 'rehire@example.com',
            'phone' => '628123456788',
            'suspended_at' => now(),
            'suspension_reason' => 'Employee offboarding: Resign',
        ]);

        $response = $this->actingAs($user)
            ->put(route('hris.employees.update', $employee), [
                'employee_code' => $employee->employee_code,
                'first_name' => $employee->first_name,
                'last_name' => $employee->last_name,
                'full_name' => $employee->full_name,
                'email' => $employee->email,
                'phone' => $employee->phone,
                'hire_date' => '2026-09-01',
                'employment_status' => 'active',
                'employment_type' => 'PKWTT',
                'division_id' => $division->id,
                'position_id' => $position->id,
                'pph21_method' => 'gross',
                'pph21_rate' => 5,
                'is_active' => true,
                'change_notes' => 'Onboard kembali (Re-hire)',
            ]);

        $response->assertSessionHasNoErrors();

        $employee->refresh();

        $this->assertSame('active', $employee->employment_status);
        $this->assertTrue($employee->is_active);
        $this->assertNull($employee->offboarded_at);
        $this->assertNull($employee->offboarding_reason);
        $this->assertNull($employee->offboarding_notes);
        $this->assertSame('2026-09-01', $employee->hire_date?->format('Y-m-d'));

        $this->assertNull($portalUser->fresh()->suspended_at);
        $this->assertNull($portalUser->fresh()->suspension_reason);

        $this->assertDatabaseHas('employee_employment_histories', [
            'employee_id' => $employee->id,
            'event_type' => 'status_change',
            'old_status' => 'resigned',
            'new_status' => 'active',
            'notes' => 'Onboard kembali (Re-hire)',
            'created_by_user_id' => $user->id,
        ]);
    }

    public function test_offboarding_rejects_date_before_hire_date(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'hire_date' => '2026-05-01',
            'employment_status' => 'active',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)
            ->from(route('hris.employees.index'))
            ->post(route('hris.employees.offboard', $employee), [
                'offboarded_at' => '2026-04-30',
                'offboarding_reason' => 'resigned',
            ]);

        $response
            ->assertRedirect(route('hris.employees.index'))
            ->assertSessionHasErrors(['offboarded_at']);

        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'employment_status' => 'active',
            'is_active' => true,
            'offboarded_at' => null,
        ]);
    }

    public function test_offboarding_employee_without_contact_does_not_suspend_unrelated_portal_user(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'email' => null,
            'phone' => null,
            'hire_date' => '2026-01-01',
            'employment_status' => 'active',
            'is_active' => true,
        ]);

        $portalUser = User::factory()->create([
            'parent_user_id' => $user->id,
            'role' => 'user',
            'suspended_at' => null,
        ]);

        $this->actingAs($user)
            ->from(route('hris.employees.index'))
            ->post(route('hris.employees.offboard', $employee), [
                'offboarded_at' => '2026-06-02',
                'offboarding_reason' => 'other',
            ])
            ->assertRedirect(route('hris.employees.index'))
            ->assertSessionHas('success');

        $this->assertNull($portalUser->fresh()->suspended_at);
    }

    public function test_division_cannot_be_deleted_when_it_has_related_data()
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $division = Division::factory()->create([
            'user_id' => $user->id,
        ]);
        Employee::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
        ]);

        $response = $this->actingAs($user)
            ->from(route('hris.employees.index'))
            ->delete(route('hris.divisions.destroy', $division));

        $response->assertRedirect(route('hris.employees.index'));
        $response->assertSessionHasErrors(['division_delete']);
    }

    public function test_primary_bank_account_switching_and_fallback_work_correctly()
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
        ]);

        $first = EmployeeBankAccount::factory()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'is_primary' => true,
        ]);

        $second = EmployeeBankAccount::factory()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'is_primary' => false,
        ]);

        $this->actingAs($user)->put(
            route('hris.employees.bank-accounts.update', [
                'employee' => $employee,
                'employeeBankAccount' => $second,
            ]),
            [
                'bank_name' => $second->bank_name,
                'account_number' => $second->account_number,
                'account_holder_name' => $second->account_holder_name,
                'branch' => $second->branch,
                'currency' => $second->currency,
                'is_primary' => true,
            ]
        )->assertRedirect();

        $this->assertDatabaseHas('employee_bank_accounts', [
            'id' => $first->id,
            'is_primary' => false,
        ]);

        $this->assertDatabaseHas('employee_bank_accounts', [
            'id' => $second->id,
            'is_primary' => true,
        ]);

        $this->actingAs($user)->delete(route('hris.employees.bank-accounts.destroy', [
            'employee' => $employee,
            'employeeBankAccount' => $second,
        ]))->assertRedirect();

        $this->assertDatabaseMissing('employee_bank_accounts', [
            'id' => $second->id,
        ]);

        $this->assertDatabaseHas('employee_bank_accounts', [
            'id' => $first->id,
            'is_primary' => true,
        ]);
    }

    public function test_bank_account_stores_fixed_allowance_amount()
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)->post(
            route('hris.employees.bank-accounts.store', $employee),
            [
                'bank_name' => 'BCA',
                'account_number' => '1234567890',
                'account_holder_name' => 'Dewi Puspita',
                'branch' => 'Makassar',
                'currency' => 'IDR',
                'fixed_allowance_amount' => '1.250.000',
                'is_primary' => true,
            ]
        )->assertRedirect();

        $this->assertDatabaseHas('employee_bank_accounts', [
            'employee_id' => $employee->id,
            'account_number' => '1234567890',
            'fixed_allowance_amount' => 1250000,
        ]);
    }

    public function test_employee_allowance_can_be_deleted()
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
        ]);

        $allowance = EmployeeAllowance::create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'name' => 'Transport',
            'amount' => 250000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->delete(route('hris.employees.allowances.destroy', [
            'employee' => $employee,
            'employeeAllowance' => $allowance,
        ]));

        $response->assertRedirect();

        $this->assertDatabaseMissing('employee_allowances', [
            'id' => $allowance->id,
        ]);
    }

    public function test_employee_allowance_accepts_masked_amount_input()
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->post(route('hris.employees.allowances.store', [
            'employee' => $employee,
        ]), [
            'name' => 'Makan',
            'amount' => '1.250.000',
            'is_active' => true,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('employee_allowances', [
            'employee_id' => $employee->id,
            'name' => 'Makan',
            'amount' => '1250000.00',
        ]);
    }

    public function test_employee_allowance_preserves_decimal_database_value_when_edited(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        $allowance = EmployeeAllowance::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'name' => 'Tunjangan Tetap',
            'amount' => 1_000_000,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->put(route('hris.employees.allowances.update', [$employee, $allowance]), [
                'name' => 'Tunjangan Tetap',
                'amount' => '1000000.00',
                'is_active' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('employee_allowances', [
            'id' => $allowance->id,
            'amount' => '1000000.00',
        ]);
    }

    public function test_employee_allowance_rejects_amount_above_masking_limit(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $employee = Employee::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->post(route('hris.employees.allowances.store', $employee), [
                'name' => 'Tunjangan Tetap',
                'amount' => '100.000.000',
                'is_active' => true,
            ])
            ->assertSessionHasErrors('amount');
    }

    public function test_multiplied_fixed_allowance_data_is_repaired(): void
    {
        $user = User::factory()->create();
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        $allowance = EmployeeAllowance::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'name' => 'Tunjangan Tetap',
            'amount' => 100_000_000,
            'is_active' => true,
        ]);

        $migration = require database_path('migrations/2026_07_22_000002_repair_multiplied_fixed_allowance_amounts.php');
        $migration->up();

        $this->assertDatabaseHas('employee_allowances', [
            'id' => $allowance->id,
            'amount' => '1000000.00',
        ]);
    }

    public function test_level_zero_to_two_position_can_only_be_assigned_to_one_employee()
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $division = Division::factory()->create([
            'user_id' => $user->id,
        ]);
        $position = Position::factory()->create([
            'division_id' => $division->id,
            'user_id' => $user->id,
            'level' => '2',
        ]);

        Employee::factory()->create([
            'user_id' => $user->id,
            'position_id' => $position->id,
            'division_id' => $division->id,
        ]);

        $response = $this->actingAs($user)
            ->from(route('hris.employees.index'))
            ->post(route('hris.employees.store'), [
                'full_name' => 'Budi',
                'hire_date' => '2026-03-01',
                'employment_status' => 'active',
                'employment_type' => 'permanent',
                'pph21_method' => 'gross',
                'pph21_rate' => '5',
                'division_id' => $division->id,
                'position_id' => $position->id,
                'is_active' => true,
            ]);

        $response->assertRedirect(route('hris.employees.index'));
        $response->assertSessionHasErrors(['position_id']);
    }

    public function test_level_zero_to_two_position_can_be_reused_per_sub_company()
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $division = Division::factory()->create([
            'user_id' => $user->id,
        ]);

        $position = Position::factory()->create([
            'division_id' => $division->id,
            'user_id' => $user->id,
            'level' => '2',
        ]);

        $firstCompany = SubCompany::query()->create([
            'user_id' => $user->id,
            'code' => 'SUB-A',
            'name' => 'Sub A',
        ]);

        $secondCompany = SubCompany::query()->create([
            'user_id' => $user->id,
            'code' => 'SUB-B',
            'name' => 'Sub B',
        ]);

        Employee::factory()->create([
            'user_id' => $user->id,
            'position_id' => $position->id,
            'division_id' => $division->id,
            'sub_company_id' => $firstCompany->id,
        ]);

        $this->actingAs($user)
            ->post(route('hris.employees.store'), [
                'full_name' => 'Manager Sub B',
                'hire_date' => '2026-03-01',
                'employment_status' => 'active',
                'employment_type' => 'OS',
                'pph21_method' => 'gross',
                'pph21_rate' => '5',
                'division_id' => $division->id,
                'sub_company_id' => $secondCompany->id,
                'position_id' => $position->id,
                'is_active' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('employees', [
            'user_id' => $user->id,
            'position_id' => $position->id,
            'sub_company_id' => $secondCompany->id,
            'first_name' => 'Manager Sub B',
        ]);

        $this->actingAs($user)
            ->from(route('hris.employees.index'))
            ->post(route('hris.employees.store'), [
                'full_name' => 'Another Manager Sub A',
                'hire_date' => '2026-03-01',
                'employment_status' => 'active',
                'employment_type' => 'OS',
                'pph21_method' => 'gross',
                'pph21_rate' => '5',
                'division_id' => $division->id,
                'sub_company_id' => $firstCompany->id,
                'position_id' => $position->id,
                'is_active' => true,
            ])
            ->assertRedirect(route('hris.employees.index'))
            ->assertSessionHasErrors(['position_id']);
    }

    public function test_level_three_to_five_position_can_be_assigned_to_multiple_employees()
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $division = Division::factory()->create([
            'user_id' => $user->id,
            'code' => 'OPS',
        ]);

        $position = Position::factory()->create([
            'division_id' => $division->id,
            'user_id' => $user->id,
            'code' => 'OP',
            'level' => '5',
        ]);

        Employee::factory()->create([
            'user_id' => $user->id,
            'position_id' => $position->id,
            'division_id' => $division->id,
        ]);

        $response = $this->actingAs($user)
            ->post(route('hris.employees.store'), [
                'full_name' => 'Andi',
                'hire_date' => '2026-03-01',
                'employment_status' => 'active',
                'employment_type' => 'permanent',
                'pph21_method' => 'gross',
                'pph21_rate' => '5',
                'division_id' => $division->id,
                'position_id' => $position->id,
                'is_active' => true,
            ]);

        $response->assertRedirect();

        $this->assertDatabaseCount('employees', 2);
        $this->assertDatabaseHas('employees', [
            'user_id' => $user->id,
            'position_id' => $position->id,
            'first_name' => 'Andi',
        ]);
    }

    public function test_sub_position_can_be_created_under_parent_position()
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $division = Division::factory()->create([
            'user_id' => $user->id,
        ]);
        $parent = Position::factory()->create([
            'division_id' => $division->id,
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->post(route('hris.positions.store'), [
            'division_id' => $division->id,
            'parent_position_id' => $parent->id,
            'code' => 'S01',
            'name' => 'Senior '.fake()->jobTitle(),
            'level' => '5',
            'description' => 'Sub posisi untuk pengujian.',
            'is_active' => true,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('positions', [
            'parent_position_id' => $parent->id,
            'division_id' => $division->id,
            'code' => 'S01',
        ]);
    }

    public function test_position_can_use_higher_level_parent_from_another_division(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $executiveDivision = Division::factory()->create(['user_id' => $user->id]);
        $operationsDivision = Division::factory()->create(['user_id' => $user->id]);
        $parent = Position::factory()->create([
            'user_id' => $user->id,
            'division_id' => $executiveDivision->id,
            'level' => '1',
        ]);

        $this->actingAs($user)->post(route('hris.positions.store'), [
            'division_id' => $operationsDivision->id,
            'parent_position_id' => $parent->id,
            'code' => 'SUP',
            'name' => 'Supervisor Operasional',
            'level' => '3',
            'is_active' => true,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('positions', [
            'division_id' => $operationsDivision->id,
            'parent_position_id' => $parent->id,
            'level' => '3',
        ]);
    }

    public function test_employee_contract_can_be_downloaded()
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $division = Division::factory()->create([
            'user_id' => $user->id,
            'name' => 'Human Resource',
        ]);

        $position = Position::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'name' => 'Crew Leader',
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employee_code' => 'CL0010326',
            'first_name' => 'Dio',
            'last_name' => 'Manuaba',
            'hire_date' => '2026-03-01',
        ]);

        $response = $this->actingAs($user)->get(
            route('hris.employees.contract', $employee)
        );

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_employee_import_template_can_be_downloaded(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('hris.employees.import-template'));

        $response->assertOk();
        $response->assertDownload('Template_Impor_Karyawan.xlsx');
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $temporaryFile = tmpfile();
        fwrite($temporaryFile, $response->streamedContent());
        $temporaryPath = stream_get_meta_data($temporaryFile)['uri'];
        $spreadsheet = IOFactory::load($temporaryPath);
        $sheet = $spreadsheet->getActiveSheet();
        $headers = $sheet->rangeToArray('A1:AF1')[0];

        $this->assertContains('Tempat Lahir', $headers);
        $this->assertContains('Nama Lengkap', $headers);
        $this->assertContains('Divisi', $headers);
        $this->assertNotNull($spreadsheet->getSheetByName('Panduan & Pilihan Data'));

        $spreadsheet->disconnectWorksheets();
        fclose($temporaryFile);
    }

    public function test_employee_export_can_be_limited_to_personal_data(): void
    {
        $this->withoutVite();

        $user = User::factory()->create(['email_verified_at' => now()]);
        Employee::factory()->create([
            'user_id' => $user->id,
            'first_name' => 'Export Personal',
            'last_name' => null,
            'birth_place' => 'Denpasar',
            'base_salary' => 7500000,
        ]);

        $response = $this->actingAs($user)->get(route('hris.employees.export', [
            'category' => 'personal',
        ]));

        $response->assertOk();
        $content = $response->streamedContent();

        $this->assertStringContainsString('Tempat Lahir', $content);
        $this->assertStringContainsString('Denpasar', $content);
        $this->assertStringNotContainsString('Gaji Pokok', $content);
        $this->assertStringNotContainsString('Status Karyawan', $content);
    }

    public function test_employee_export_supports_payroll_and_all_categories(): void
    {
        $this->withoutVite();

        $user = User::factory()->create(['email_verified_at' => now()]);
        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'first_name' => 'Export Payroll',
            'last_name' => null,
            'base_salary' => 7500000,
        ]);
        $employee->bankAccounts()->create([
            'user_id' => $user->id,
            'bank_name' => 'Bank Uji',
            'account_number' => '1234567890',
            'account_holder_name' => 'Export Payroll',
            'currency' => 'IDR',
            'fixed_allowance_amount' => 500000,
            'is_primary' => true,
        ]);
        $employee->allowances()->create([
            'user_id' => $user->id,
            'name' => 'Transport',
            'amount' => 250000,
            'is_active' => true,
        ]);

        $payrollContent = $this->actingAs($user)
            ->get(route('hris.employees.export', ['category' => 'payroll']))
            ->streamedContent();

        $this->assertStringContainsString('Gaji Pokok', $payrollContent);
        $this->assertStringContainsString('Bank Uji', $payrollContent);
        $this->assertStringContainsString('Transport: 250000.00', $payrollContent);
        $this->assertStringNotContainsString('Tempat Lahir', $payrollContent);

        $allContent = $this->actingAs($user)
            ->get(route('hris.employees.export', ['category' => 'all']))
            ->streamedContent();

        $this->assertStringContainsString('Tempat Lahir', $allContent);
        $this->assertStringContainsString('No. KTP', $allContent);
        $this->assertStringContainsString('Gaji Pokok', $allContent);
        $this->assertStringContainsString('Status Karyawan', $allContent);
    }

    public function test_employee_export_rejects_unknown_category(): void
    {
        $this->withoutVite();

        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('hris.employees.export', ['category' => 'unknown']))
            ->assertSessionHasErrors('category');
    }

    public function test_employee_export_prefixes_long_numbers_as_spreadsheet_text(): void
    {
        $this->withoutVite();

        $user = User::factory()->create(['email_verified_at' => now()]);
        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'first_name' => 'Nomor Panjang',
            'last_name' => null,
            'phone' => '081234567890',
            'emergency_contact_phone' => '089876543210',
            'family_card_number' => '5103012345678901',
            'ktp_number' => '5103012345678902',
            'npwp_number' => '1234567890123456',
            'bpjs_kesehatan_number' => '0001234567890',
            'sim_a_number' => '123456789012',
        ]);
        $employee->bankAccounts()->create([
            'user_id' => $user->id,
            'bank_name' => 'Bank Uji',
            'account_number' => '0012345678901234',
            'account_holder_name' => 'Nomor Panjang',
            'currency' => 'IDR',
            'is_primary' => true,
        ]);

        $content = $this->actingAs($user)
            ->get(route('hris.employees.export', [
                'category' => 'all',
                'format' => 'xls',
            ]))
            ->streamedContent();

        $this->assertStringContainsString("'081234567890", $content);
        $this->assertStringContainsString("'5103012345678901", $content);
        $this->assertStringContainsString("'5103012345678902", $content);
        $this->assertStringContainsString("'0001234567890", $content);
        $this->assertStringContainsString("'0012345678901234", $content);
    }

    public function test_employee_export_can_be_downloaded_as_pdf(): void
    {
        $this->withoutVite();
        $this->travelTo(now()->setDate(2026, 7, 20)->setTime(10, 15));

        $user = User::factory()->create(['email_verified_at' => now()]);
        Employee::factory()->create([
            'user_id' => $user->id,
            'first_name' => 'Export PDF',
            'last_name' => null,
        ]);

        $response = $this->actingAs($user)->get(route('hris.employees.export', [
            'category' => 'personal',
            'format' => 'pdf',
        ]));

        $response->assertOk();
        $response->assertDownload('employees_personal_20260720_101500.pdf');
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_employee_export_rejects_unknown_format(): void
    {
        $this->withoutVite();

        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('hris.employees.export', [
                'category' => 'personal',
                'format' => 'csv',
            ]))
            ->assertSessionHasErrors('format');
    }

    public function test_admin_can_import_employees_from_xlsx(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $division = Division::factory()->create([
            'user_id' => $user->id,
            'code' => 'HR',
        ]);

        $position = Position::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'code' => 'STF',
            'level' => '4',
        ]);

        $file = $this->buildEmployeeImportFile([
            [
                'full_name' => 'Dio Manuaba',
                'email' => 'dio@example.com',
                'phone' => '08123456789',
                'gender' => 'male',
                'birth_place' => 'Denpasar',
                'birth_date' => '1998-05-20',
                'last_education' => 'S1',
                'marital_status' => 'single',
                'children_count' => '0',
                'hire_date' => '2026-03-01',
                'employment_status' => 'active',
                'employment_type' => 'permanent',
                'pph21_method' => 'gross',
                'pph21_rate' => '5',
                'division_code' => 'HR',
                'position_code' => 'STF',
                'manager_employee_code' => '',
                'base_salary' => '5000000',
                'address' => 'Jalan Mawar',
                'family_card_number' => '',
                'bpjs_kesehatan_number' => '',
                'bpjs_ketenagakerjaan_number' => '',
                'sim_a_number' => '',
                'sim_b_number' => '',
                'sim_c_number' => '',
                'biological_mother_name' => 'Ni Made Sari',
                'emergency_contact_name' => 'Rina',
                'emergency_contact_phone' => '0811111111',
                'notes' => 'Import test',
                'is_active' => '1',
            ],
        ]);

        $response = $this->actingAs($user)->post(route('hris.employees.import'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('employees', [
            'user_id' => $user->id,
            'first_name' => 'Dio Manuaba',
            'last_name' => null,
            'email' => 'dio@example.com',
            'birth_place' => 'Denpasar',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'base_salary' => '5000000.00',
        ]);
    }

    public function test_admin_can_import_employees_with_indonesian_headers_and_custom_code(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $division = Division::factory()->create([
            'user_id' => $user->id,
            'code' => 'FNB',
            'name' => 'FnB Services',
        ]);

        $position = Position::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'code' => 'POS-FT',
            'name' => 'Fulltimer',
            'level' => '4',
        ]);

        $file = $this->buildEmployeeImportFile([
            [
                'Kode Pegawai' => 'TDPM-001',
                'Nama' => 'Sabrina Ayu Fitriyah',
                'Email' => 'sabrina@example.com',
                'Telepon' => '62882005766747',
                'Jenis Kelamin' => 'female',
                'Tempat Lahir' => 'semarang',
                'Tanggal Lahir' => '2000-12-26',
                'Pendidikan Terakhir' => 'SMA',
                'Status Pernikahan' => 'single',
                'Jumlah Anak' => '0',
                'Tanggal Masuk' => '2023-10-06',
                'Status Karyawan' => 'Aktif',
                'Tipe Karyawan' => 'PKWTT',
                'Gaji Pokok' => '3200000',
                'Tunjangan Tetap' => '800000',
                'Divisi' => 'FnB Services',
                'Jabatan' => 'Fulltimer',
                'Bank Utama' => 'MANDIRI',
                'No. Rekening' => '1350020990899',
                'Nama Pemilik Rekening' => 'SABRINA AYU FITRIYAH',
                'Alamat KTP' => 'JL. Delta Mas 3',
                'No. KTP' => '3374026612000003',
                'No. KK' => '337402170712005',
                'Aktif' => 'Ya',
            ],
        ]);

        $response = $this->actingAs($user)->post(route('hris.employees.import'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('employees', [
            'user_id' => $user->id,
            'employee_code' => 'TDPM-001',
            'first_name' => 'Sabrina Ayu Fitriyah',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'base_salary' => '3200000.00',
            'employment_status' => 'active',
            'employment_type' => 'PKWTT',
        ]);

        $employee = \App\Models\Employee::where('employee_code', 'TDPM-001')->first();
        $this->assertNotNull($employee);

        $this->assertDatabaseHas('employee_bank_accounts', [
            'employee_id' => $employee->id,
            'bank_name' => 'MANDIRI',
            'account_number' => '1350020990899',
        ]);

        $this->assertDatabaseHas('employee_allowances', [
            'employee_id' => $employee->id,
            'amount' => '800000.00',
        ]);
    }

    public function test_admin_can_import_employees_with_simplified_minimal_columns(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $division = Division::factory()->create([
            'user_id' => $user->id,
            'code' => 'OPS',
            'name' => 'Operational',
        ]);

        $position = Position::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'code' => 'STF-OP',
            'name' => 'Staff Operasional',
            'level' => '4',
        ]);

        $file = $this->buildEmployeeImportFile([
            [
                'Nama Lengkap' => 'Budi Santoso',
                'Divisi' => 'Operational',
                'Jabatan' => 'Staff Operasional',
            ],
        ]);

        $response = $this->actingAs($user)->post(route('hris.employees.import'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('employees', [
            'user_id' => $user->id,
            'first_name' => 'Budi Santoso',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'employment_status' => 'active',
            'employment_type' => 'PKWTT',
        ]);

        $employee = \App\Models\Employee::where('user_id', $user->id)->where('first_name', 'Budi Santoso')->first();
        $this->assertNotNull($employee);
        $this->assertSame(now()->toDateString(), $employee->hire_date?->format('Y-m-d'));
        $this->assertEquals(0, (float) $employee->base_salary);
    }

    public function test_employee_import_fails_when_division_code_is_unknown(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $division = Division::factory()->create([
            'user_id' => $user->id,
            'code' => 'HR',
        ]);

        Position::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'code' => 'STF',
            'level' => '4',
        ]);

        $file = $this->buildEmployeeImportFile([
            [
                'full_name' => 'Dio Manuaba',
                'email' => 'dio@example.com',
                'phone' => '08123456789',
                'gender' => 'male',
                'birth_date' => '1998-05-20',
                'last_education' => 'S1',
                'marital_status' => 'single',
                'children_count' => '0',
                'hire_date' => '2026-03-01',
                'employment_status' => 'active',
                'employment_type' => 'permanent',
                'pph21_method' => 'gross',
                'pph21_rate' => '5',
                'division_code' => 'XXX',
                'position_code' => 'STF',
                'manager_employee_code' => '',
                'base_salary' => '5000000',
                'address' => 'Jalan Mawar',
                'family_card_number' => '',
                'bpjs_kesehatan_number' => '',
                'bpjs_ketenagakerjaan_number' => '',
                'sim_a_number' => '',
                'sim_b_number' => '',
                'sim_c_number' => '',
                'biological_mother_name' => 'Ni Made Sari',
                'emergency_contact_name' => 'Rina',
                'emergency_contact_phone' => '0811111111',
                'notes' => 'Import test',
                'is_active' => '1',
            ],
        ]);

        $response = $this->actingAs($user)
            ->from(route('hris.employees.index'))
            ->post(route('hris.employees.import'), [
                'import_file' => $file,
            ]);

        $response->assertRedirect(route('hris.employees.index'));
        $response->assertSessionHasErrors(['import_file']);
        $this->assertDatabaseCount('employees', 0);
    }

    public function test_two_companies_can_store_same_division_code_and_name(): void
    {
        $firstUser = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $secondUser = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($firstUser)->post(route('hris.divisions.store'), [
            'code' => 'HR',
            'name' => 'Human Resource',
            'is_active' => true,
        ])->assertRedirect();

        $this->actingAs($secondUser)->post(route('hris.divisions.store'), [
            'code' => 'HR',
            'name' => 'Human Resource',
            'is_active' => true,
        ])->assertRedirect();

        $this->assertDatabaseCount('divisions', 2);
        $this->assertDatabaseHas('divisions', [
            'user_id' => $firstUser->id,
            'code' => 'HR',
            'name' => 'Human Resource',
        ]);
        $this->assertDatabaseHas('divisions', [
            'user_id' => $secondUser->id,
            'code' => 'HR',
            'name' => 'Human Resource',
        ]);
    }

    public function test_two_companies_can_store_same_position_code(): void
    {
        $firstUser = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $secondUser = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $firstDivision = Division::factory()->create([
            'user_id' => $firstUser->id,
        ]);

        $secondDivision = Division::factory()->create([
            'user_id' => $secondUser->id,
        ]);

        $this->actingAs($firstUser)->post(route('hris.positions.store'), [
            'division_id' => $firstDivision->id,
            'code' => 'MGR',
            'name' => 'Manager',
            'level' => '2',
            'is_active' => true,
        ])->assertRedirect();

        $this->actingAs($secondUser)->post(route('hris.positions.store'), [
            'division_id' => $secondDivision->id,
            'code' => 'MGR',
            'name' => 'Manager',
            'level' => '2',
            'is_active' => true,
        ])->assertRedirect();

        $this->assertDatabaseCount('positions', 2);
        $this->assertDatabaseHas('positions', [
            'user_id' => $firstUser->id,
            'code' => 'MGR',
        ]);
        $this->assertDatabaseHas('positions', [
            'user_id' => $secondUser->id,
            'code' => 'MGR',
        ]);
    }

    public function test_two_companies_can_store_same_employee_email_and_generated_code(): void
    {
        $firstUser = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $secondUser = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $firstDivision = Division::factory()->create([
            'user_id' => $firstUser->id,
            'code' => 'OPS',
        ]);

        $secondDivision = Division::factory()->create([
            'user_id' => $secondUser->id,
            'code' => 'OPS',
        ]);

        $firstPosition = Position::factory()->create([
            'user_id' => $firstUser->id,
            'division_id' => $firstDivision->id,
            'code' => 'STF',
            'level' => '4',
        ]);

        $secondPosition = Position::factory()->create([
            'user_id' => $secondUser->id,
            'division_id' => $secondDivision->id,
            'code' => 'STF',
            'level' => '4',
        ]);

        $payload = [
            'full_name' => 'Ayu Lestari',
            'email' => 'ayu@example.com',
            'hire_date' => '2026-03-01',
            'employment_status' => 'active',
            'employment_type' => 'permanent',
            'pph21_method' => 'gross',
            'pph21_rate' => '5',
            'base_salary' => '5.000.000',
            'is_active' => true,
        ];

        $this->actingAs($firstUser)->post(route('hris.employees.store'), [
            ...$payload,
            'division_id' => $firstDivision->id,
            'position_id' => $firstPosition->id,
        ])->assertRedirect();

        $this->actingAs($secondUser)->post(route('hris.employees.store'), [
            ...$payload,
            'division_id' => $secondDivision->id,
            'position_id' => $secondPosition->id,
        ])->assertRedirect();

        $this->assertDatabaseCount('employees', 2);
        $this->assertDatabaseHas('employees', [
            'user_id' => $firstUser->id,
            'email' => 'ayu@example.com',
            'employee_code' => 'STF0010326',
        ]);
        $this->assertDatabaseHas('employees', [
            'user_id' => $secondUser->id,
            'email' => 'ayu@example.com',
            'employee_code' => 'STF0010326',
        ]);
    }

    public function test_employee_requires_valid_pph21_method_and_rate(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $division = Division::factory()->create([
            'user_id' => $user->id,
            'code' => 'HR',
        ]);

        $position = Position::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'code' => 'STF',
            'level' => '4',
        ]);

        $response = $this->actingAs($user)
            ->from(route('hris.employees.index'))
            ->post(route('hris.employees.store'), [
                'full_name' => 'Karyawan Tes',
                'hire_date' => '2026-03-01',
                'employment_status' => 'active',
                'employment_type' => 'permanent',
                'division_id' => $division->id,
                'position_id' => $position->id,
                'pph21_method' => 'invalid_method',
                'pph21_rate' => '10.5',
                'is_active' => true,
            ]);

        $response->assertRedirect(route('hris.employees.index'));
        $response->assertSessionHasErrors(['pph21_method', 'pph21_rate']);
    }

    public function test_employee_can_be_stored_and_updated_with_pph21_disabled(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $division = Division::factory()->create([
            'user_id' => $user->id,
            'code' => 'OPS',
        ]);

        $position = Position::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'code' => 'STF',
            'level' => '4',
        ]);

        $response = $this->actingAs($user)
            ->from(route('hris.employees.index'))
            ->post(route('hris.employees.store'), [
                'full_name' => 'Karyawan Bebas Pajak',
                'hire_date' => '2026-03-01',
                'employment_status' => 'active',
                'employment_type' => 'freelance',
                'division_id' => $division->id,
                'position_id' => $position->id,
                'pph21_enabled' => false,
                'is_active' => true,
            ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('hris.employees.index'));

        $employee = Employee::query()->where('first_name', 'Karyawan Bebas Pajak')->firstOrFail();
        $this->assertFalse((bool) $employee->pph21_enabled);
        $this->assertSame('none', $employee->pph21_method);
        $this->assertEquals(0, (float) $employee->pph21_rate);

        // Update employee enabling PPh21
        $this->actingAs($user)
            ->from(route('hris.employees.index'))
            ->put(route('hris.employees.update', $employee), [
                'employee_code' => $employee->employee_code,
                'full_name' => 'Karyawan Bebas Pajak',
                'hire_date' => '2026-03-01',
                'employment_status' => 'active',
                'employment_type' => 'freelance',
                'division_id' => $division->id,
                'position_id' => $position->id,
                'pph21_enabled' => true,
                'pph21_method' => 'gross',
                'pph21_rate' => 50000,
                'ptkp_category' => 'TK/0',
                'is_active' => true,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('hris.employees.index'));

        $employee->refresh();
        $this->assertTrue((bool) $employee->pph21_enabled);
        $this->assertSame('gross', $employee->pph21_method);
        $this->assertEquals(50000, (float) $employee->pph21_rate);
    }

    public function test_employee_table_defaults_to_sorting_by_company_internal_first_then_id_contract_and_name(): void
    {
        $this->withoutVite();

        $user = User::factory()->create(['email_verified_at' => now()]);
        $subCompanyA = SubCompany::query()->create([
            'user_id' => $user->id,
            'code' => 'ASC',
            'name' => 'Alpha Sub Company',
        ]);
        $subCompanyB = SubCompany::query()->create([
            'user_id' => $user->id,
            'code' => 'BSC',
            'name' => 'Beta Sub Company',
        ]);

        $division = Division::factory()->create(['user_id' => $user->id]);
        $position = Position::factory()->create([
            'user_id' => $user->id,
            'division_id' => $division->id,
            'level' => '4',
        ]);

        // SubCompany A employee
        $empSubA = Employee::factory()->create([
            'user_id' => $user->id,
            'sub_company_id' => $subCompanyA->id,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'first_name' => 'SubA',
            'last_name' => 'Person',
        ]);

        // Internal employee 1
        $empInternal2 = Employee::factory()->create([
            'user_id' => $user->id,
            'sub_company_id' => null,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'first_name' => 'InternalTwo',
            'last_name' => 'Person',
        ]);

        // Internal employee 2
        $empInternal1 = Employee::factory()->create([
            'user_id' => $user->id,
            'sub_company_id' => null,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'first_name' => 'InternalOne',
            'last_name' => 'Person',
        ]);

        // SubCompany B employee
        $empSubB = Employee::factory()->create([
            'user_id' => $user->id,
            'sub_company_id' => $subCompanyB->id,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'first_name' => 'SubB',
            'last_name' => 'Person',
        ]);

        $firstInternalId = min($empInternal1->id, $empInternal2->id);
        $secondInternalId = max($empInternal1->id, $empInternal2->id);

        $this->actingAs($user)
            ->get(route('hris.employees.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.sort', 'sub_company')
                ->where('employees.data.0.id', $firstInternalId)
                ->where('employees.data.1.id', $secondInternalId)
                ->where('employees.data.2.id', $empSubA->id)
                ->where('employees.data.3.id', $empSubB->id)
            );
    }

    public function test_employee_document_can_be_uploaded_and_downloaded(): void
    {
        Storage::fake('r2');

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)->post(route('hris.employees.documents.store', $employee), [
            'document_type' => 'ktp',
            'document_number' => '3174-0001',
            'issued_at' => '2026-01-01',
            'expires_at' => now()->addYear()->toDateString(),
            'issuing_authority' => 'Disdukcapil',
            'document_file' => UploadedFile::fake()->create('ktp.pdf', 120, 'application/pdf'),
        ])->assertRedirect();

        $document = EmployeeDocument::query()->firstOrFail();

        $this->assertSame('ktp', $document->document_type);
        Storage::disk('r2')->assertExists($document->file_path);

        $response = $this->actingAs($user)->get(route('hris.employees.documents.download', [
            'employee' => $employee,
            'employeeDocument' => $document,
        ]));

        $response->assertOk();
        $response->assertHeader('content-disposition', 'attachment; filename=ktp.pdf');
    }

    public function test_employee_document_can_be_updated_and_deleted(): void
    {
        Storage::fake('r2');

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
        ]);

        $document = EmployeeDocument::create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'document_type' => 'npwp',
            'document_number' => '09.111.222.3-444.000',
            'file_disk' => 'r2',
            'file_path' => UploadedFile::fake()->create('npwp.pdf', 100, 'application/pdf')
                ->store("employee-documents/{$employee->id}", 'r2'),
            'file_original_name' => 'npwp.pdf',
        ]);

        $oldPath = $document->file_path;

        $this->actingAs($user)->post(route('hris.employees.documents.update', [
            'employee' => $employee,
            'employeeDocument' => $document,
        ]), [
            '_method' => 'PUT',
            'document_type' => 'npwp',
            'document_number' => '09.111.222.3-555.000',
            'document_file' => UploadedFile::fake()->create('npwp-baru.pdf', 128, 'application/pdf'),
        ])->assertRedirect();

        $document->refresh();

        $this->assertSame('09.111.222.3-555.000', $document->document_number);
        $this->assertNotSame($oldPath, $document->file_path);
        Storage::disk('r2')->assertMissing($oldPath);
        Storage::disk('r2')->assertExists($document->file_path);

        $path = $document->file_path;

        $this->actingAs($user)->delete(route('hris.employees.documents.destroy', [
            'employee' => $employee,
            'employeeDocument' => $document,
        ]))->assertRedirect();

        $this->assertDatabaseMissing('employee_documents', [
            'id' => $document->id,
        ]);
        Storage::disk('r2')->assertMissing($path);
    }

    public function test_employee_document_compliance_status_is_reported_correctly(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
        ]);

        $missing = EmployeeDocument::create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'document_type' => 'ktp',
        ]);
        $expired = EmployeeDocument::create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'document_type' => 'npwp',
            'file_disk' => 'local',
            'file_path' => 'employee-documents/test-expired.pdf',
            'expires_at' => now()->subDay()->toDateString(),
        ]);
        $expiring = EmployeeDocument::create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'document_type' => 'sim',
            'file_disk' => 'local',
            'file_path' => 'employee-documents/test-expiring.pdf',
            'expires_at' => now()->addDays(15)->toDateString(),
        ]);
        $valid = EmployeeDocument::create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'document_type' => 'passport',
            'file_disk' => 'local',
            'file_path' => 'employee-documents/test-valid.pdf',
            'expires_at' => now()->addDays(90)->toDateString(),
        ]);

        $this->assertSame('missing', $missing->complianceStatus());
        $this->assertSame('expired', $expired->complianceStatus());
        $this->assertSame('expiring', $expiring->complianceStatus());
        $this->assertSame('valid', $valid->complianceStatus());
    }

    public function test_admin_can_store_and_update_employee_with_bank_account(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $division = Division::factory()->create(['user_id' => $user->id]);
        $position = Position::factory()->create(['user_id' => $user->id, 'division_id' => $division->id]);

        $response = $this->actingAs($user)->post(route('hris.employees.store'), [
            'full_name' => 'John Doe',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'hire_date' => '2026-01-01',
            'employment_status' => 'active',
            'employment_type' => 'PKWTT',
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'base_salary' => '5000000',
            'bank_name' => 'BCA',
            'account_number' => '8915295441',
            'account_holder_name' => 'JOHN DOE',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $employee = Employee::where('user_id', $user->id)->where('first_name', 'John Doe')->first();
        $this->assertNotNull($employee);

        $this->assertDatabaseHas('employee_bank_accounts', [
            'employee_id' => $employee->id,
            'bank_name' => 'BCA',
            'account_number' => '8915295441',
            'account_holder_name' => 'JOHN DOE',
            'is_primary' => true,
        ]);

        // Now update bank account
        $updateResponse = $this->actingAs($user)->put(route('hris.employees.update', $employee), [
            'employee_code' => $employee->employee_code,
            'full_name' => 'John Doe',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'hire_date' => '2026-01-01',
            'employment_status' => 'active',
            'employment_type' => 'PKWTT',
            'pph21_method' => 'gross',
            'pph21_rate' => 0,
            'base_salary' => '6000000',
            'bank_name' => 'MANDIRI',
            'account_number' => '1350020990899',
            'account_holder_name' => 'JOHN DOE',
        ]);

        $updateResponse->assertRedirect();
        $updateResponse->assertSessionHasNoErrors();

        $this->assertDatabaseHas('employee_bank_accounts', [
            'employee_id' => $employee->id,
            'bank_name' => 'MANDIRI',
            'account_number' => '1350020990899',
            'is_primary' => true,
        ]);
    }

    public function test_admin_can_import_employees_with_combo_and_various_bank_columns(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $division = Division::factory()->create(['user_id' => $user->id, 'name' => 'Engineering']);
        $position = Position::factory()->create(['user_id' => $user->id, 'division_id' => $division->id, 'name' => 'Developer']);

        $file = $this->buildEmployeeImportFile([
            [
                'Nama Lengkap' => 'Jane Smith',
                'Divisi' => 'Engineering',
                'Jabatan' => 'Developer',
                'Rekening Bank' => 'BCA 8915295441',
            ],
        ]);

        $response = $this->actingAs($user)->post(route('hris.employees.import'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $employee = Employee::where('user_id', $user->id)->where('first_name', 'Jane Smith')->first();
        $this->assertNotNull($employee);

        $this->assertDatabaseHas('employee_bank_accounts', [
            'employee_id' => $employee->id,
            'bank_name' => 'BCA',
            'account_number' => '8915295441',
            'account_holder_name' => 'Jane Smith',
            'is_primary' => true,
        ]);
    }

    public function test_admin_can_reimport_to_update_existing_employees_and_bank_accounts(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $division = Division::factory()->create(['user_id' => $user->id, 'name' => 'Engineering']);
        $position = Position::factory()->create(['user_id' => $user->id, 'division_id' => $division->id, 'name' => 'Developer']);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'employee_code' => 'EMP-TEST-99',
            'first_name' => 'Existing Employee',
            'division_id' => $division->id,
            'position_id' => $position->id,
        ]);

        $this->assertDatabaseMissing('employee_bank_accounts', [
            'employee_id' => $employee->id,
        ]);

        $file = $this->buildEmployeeImportFile([
            [
                'Kode Pegawai' => 'EMP-TEST-99',
                'Nama Lengkap' => 'Existing Employee Updated',
                'Divisi' => 'Engineering',
                'Jabatan' => 'Developer',
                'Bank' => 'BRI',
                'No. Rekening' => '02930129301',
                'Nama Pemilik Rekening' => 'EXISTING EMPLOYEE',
            ],
        ]);

        $response = $this->actingAs($user)->post(route('hris.employees.import'), [
            'import_file' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'first_name' => 'Existing Employee Updated',
        ]);

        $this->assertDatabaseHas('employee_bank_accounts', [
            'employee_id' => $employee->id,
            'bank_name' => 'BRI',
            'account_number' => '02930129301',
            'account_holder_name' => 'EXISTING EMPLOYEE',
        ]);
    }

    /**
     * @param  array<int, array<string, string>>  $rows
     */
    private function buildEmployeeImportFile(array $rows, ?array $customHeaders = null): UploadedFile
    {
        $headers = $customHeaders ?? ($rows !== [] ? array_keys($rows[0]) : [
            'full_name',
            'email',
            'phone',
            'gender',
            'birth_place',
            'birth_date',
            'last_education',
            'marital_status',
            'children_count',
            'hire_date',
            'employment_status',
            'employment_type',
            'pph21_method',
            'pph21_rate',
            'division_code',
            'position_code',
            'manager_employee_code',
            'base_salary',
            'address',
            'family_card_number',
            'bpjs_kesehatan_number',
            'bpjs_ketenagakerjaan_number',
            'sim_a_number',
            'sim_b_number',
            'sim_c_number',
            'biological_mother_name',
            'emergency_contact_name',
            'emergency_contact_phone',
            'notes',
            'is_active',
        ]);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        foreach ($headers as $index => $header) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($index + 1).'1', $header);
        }

        foreach ($rows as $rowIndex => $row) {
            foreach ($headers as $columnIndex => $header) {
                $sheet->setCellValue(
                    Coordinate::stringFromColumnIndex($columnIndex + 1).($rowIndex + 2),
                    $row[$header] ?? ''
                );
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'employee-import');
        $writer = new Xlsx($spreadsheet);
        $writer->save($path);
        $spreadsheet->disconnectWorksheets();

        return new UploadedFile(
            $path,
            'employees.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    public function test_admin_can_reset_employee_face_verification(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'first_name' => 'Doni',
            'last_name' => 'Tata',
            'face_embedding' => array_fill(0, 128, 0.35),
            'face_photo_url' => 'https://example.com/faces/doni.jpg',
            'face_enrolled_at' => now(),
        ]);

        $response = $this->actingAs($user)->delete(route('hris.employees.reset-face', $employee->id));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $fresh = $employee->fresh();
        $this->assertNull($fresh->face_embedding);
        $this->assertNull($fresh->face_photo_url);
        $this->assertNull($fresh->face_enrolled_at);
    }

    public function test_admin_can_store_and_update_employee_with_salary_type_and_bpjs_reported_wage(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $division = Division::factory()->create(['user_id' => $user->id, 'code' => 'IT']);
        $position = Position::factory()->create(['user_id' => $user->id, 'division_id' => $division->id, 'level' => 3]);

        $response = $this->actingAs($user)->post(route('hris.employees.store'), [
            'full_name' => 'Budi Santoso',
            'first_name' => 'Budi',
            'last_name' => 'Santoso',
            'email' => 'budi.santoso@example.com',
            'gender' => 'male',
            'hire_date' => '2026-03-01',
            'employment_status' => 'active',
            'employment_type' => 'permanent',
            'pph21_method' => 'gross',
            'pph21_rate' => 5,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'base_salary' => '10.000.000',
            'salary_type' => 'net',
            'bpjs_kesehatan_enabled' => true,
            'bpjs_kesehatan_reported_wage' => '5.000.000',
            'is_active' => true,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $employee = Employee::query()->where('email', 'budi.santoso@example.com')->firstOrFail();
        $this->assertEquals('net', $employee->salary_type);
        $this->assertEquals(5000000.00, (float) $employee->bpjs_kesehatan_reported_wage);

        // Update to gross and different reported wage
        $updateResponse = $this->actingAs($user)->put(route('hris.employees.update', $employee->id), [
            'full_name' => 'Budi Santoso',
            'employee_code' => $employee->employee_code,
            'first_name' => 'Budi',
            'last_name' => 'Santoso',
            'email' => 'budi.santoso@example.com',
            'gender' => 'male',
            'hire_date' => '2026-03-01',
            'employment_status' => 'active',
            'employment_type' => 'permanent',
            'pph21_method' => 'gross',
            'pph21_rate' => 5,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'base_salary' => '10.000.000',
            'salary_type' => 'gross',
            'bpjs_kesehatan_enabled' => true,
            'bpjs_kesehatan_reported_wage' => '7.500.000',
            'is_active' => true,
        ]);

        $updateResponse->assertRedirect();
        $updateResponse->assertSessionHasNoErrors();

        $employee->refresh();
        $this->assertEquals('gross', $employee->salary_type);
        $this->assertEquals(7500000.00, (float) $employee->bpjs_kesehatan_reported_wage);
    }
}

