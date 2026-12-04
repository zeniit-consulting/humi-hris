<?php

namespace Tests\Feature\Hris;

use App\Models\CompanySetting;
use App\Models\Division;
use App\Models\Employee;
use App\Models\EmployeeReprimand;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReprimandAutoLetterPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_sp1_sp2_sp3_generate_pdf_without_upload_while_verbal_returns_404(): void
    {
        $this->withoutVite();

        $owner = User::factory()->create(['email_verified_at' => now()]);
        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Teguran Nusantara',
            'location_name' => 'Jakarta',
            'location_address' => 'Jl. Sudirman Kav. 10, Jakarta',
        ]);

        $division = Division::factory()->create(['user_id' => $owner->id, 'name' => 'Operasional']);
        $position = Position::factory()->create([
            'user_id' => $owner->id,
            'division_id' => $division->id,
            'name' => 'Staff Operasional',
            'level' => '5',
        ]);

        $employeeUser = User::factory()->create([
            'parent_user_id' => $owner->id,
            'role' => 'user',
            'password' => Hash::make('password123'),
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'employee_code' => 'EMP-SP-01',
            'first_name' => 'Siti',
            'last_name' => 'Rahmawati',
            'email' => $employeeUser->email,
            'division_id' => $division->id,
            'position_id' => $position->id,
        ]);

        foreach (['sp1', 'sp2', 'sp3', 'verbal'] as $level) {
            $this->actingAs($owner)
                ->post(route('hris.reprimands.store'), [
                    'employee_id' => $employee->id,
                    'level' => $level,
                    'issued_date' => '2026-08-10',
                    'incident_date' => '2026-08-09',
                    'validity_months' => 6,
                    'subject' => 'Pelanggaran '.$level,
                    'description' => 'Uraian pelanggaran untuk '.$level,
                    'action_plan' => 'Evaluasi mingguan bersama atasan.',
                ])
                ->assertRedirect(route('hris.reprimands.index'));
        }

        $sp1 = EmployeeReprimand::query()->where('employee_id', $employee->id)->where('level', 'sp1')->firstOrFail();
        $sp2 = EmployeeReprimand::query()->where('employee_id', $employee->id)->where('level', 'sp2')->firstOrFail();
        $sp3 = EmployeeReprimand::query()->where('employee_id', $employee->id)->where('level', 'sp3')->firstOrFail();
        $verbal = EmployeeReprimand::query()->where('employee_id', $employee->id)->where('level', 'verbal')->firstOrFail();

        $this->actingAs($owner)
            ->get(route('hris.reprimands.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('reprimands.data', 4)
            );

        foreach ([$sp1, $sp2, $sp3] as $reprimand) {
            $previewResponse = $this->actingAs($owner)
                ->get(route('hris.reprimands.letter-preview', $reprimand));
            $previewResponse->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $previewResponse->headers->get('content-type'));

            $downloadResponse = $this->actingAs($owner)
                ->get(route('hris.reprimands.letter-download', $reprimand));
            $downloadResponse->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $downloadResponse->headers->get('content-type'));
        }

        $this->actingAs($owner)
            ->get(route('hris.reprimands.letter-preview', $verbal))
            ->assertNotFound();
        $this->actingAs($owner)
            ->get(route('hris.reprimands.letter-download', $verbal))
            ->assertNotFound();

        // Portal self-service employee can download own SP letter but not verbal
        $this->actingAs($employeeUser)
            ->get(route('portal.api.reprimands.letter-download', $sp1))
            ->assertOk();
        $this->actingAs($employeeUser)
            ->get(route('portal.api.reprimands.letter-download', $verbal))
            ->assertNotFound();

        // Cross-tenant access must be rejected
        $otherOwner = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($otherOwner)
            ->get(route('hris.reprimands.letter-download', $sp1))
            ->assertNotFound();
    }
}
