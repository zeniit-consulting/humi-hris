<?php

namespace Tests\Feature\Hris;

use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\SubCompany;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DivisionAndPositionDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_division_can_be_deleted(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $division = Division::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->from(route('hris.employees.master-data'))
            ->delete(route('hris.divisions.destroy', $division))
            ->assertRedirect(route('hris.employees.master-data'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('divisions', ['id' => $division->id]);
    }

    public function test_division_with_positions_or_employees_cannot_be_deleted(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $divisionWithPosition = Division::factory()->create(['user_id' => $owner->id]);
        Position::factory()->create([
            'user_id' => $owner->id,
            'division_id' => $divisionWithPosition->id,
        ]);

        $this->actingAs($owner)
            ->from(route('hris.employees.master-data'))
            ->delete(route('hris.divisions.destroy', $divisionWithPosition))
            ->assertRedirect(route('hris.employees.master-data'))
            ->assertSessionHasErrors(['division_delete']);

        $this->assertDatabaseHas('divisions', ['id' => $divisionWithPosition->id]);

        // Scoped sub-user must also be blocked when another sub-company's employee occupies the division
        $subCompanyA = SubCompany::query()->create(['user_id' => $owner->id, 'code' => 'SCA', 'name' => 'Sub A']);
        $subCompanyB = SubCompany::query()->create(['user_id' => $owner->id, 'code' => 'SCB', 'name' => 'Sub B']);
        $divisionWithHiddenEmployee = Division::factory()->create(['user_id' => $owner->id]);
        Employee::factory()->create([
            'user_id' => $owner->id,
            'division_id' => $divisionWithHiddenEmployee->id,
            'sub_company_id' => $subCompanyB->id,
        ]);

        $subUser = User::factory()->create([
            'role' => 'admin',
            'parent_user_id' => $owner->id,
            'client_sub_company_id' => $subCompanyA->id,
            'permissions' => ['employees'],
            'email_verified_at' => now(),
        ]);

        $this->actingAs($subUser)
            ->from(route('hris.employees.master-data'))
            ->delete(route('hris.divisions.destroy', $divisionWithHiddenEmployee))
            ->assertRedirect(route('hris.employees.master-data'))
            ->assertSessionHasErrors(['division_delete']);

        $this->assertDatabaseHas('divisions', ['id' => $divisionWithHiddenEmployee->id]);
    }

    public function test_empty_position_can_be_deleted(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $division = Division::factory()->create(['user_id' => $owner->id]);
        $position = Position::factory()->create([
            'user_id' => $owner->id,
            'division_id' => $division->id,
        ]);

        $this->actingAs($owner)
            ->from(route('hris.employees.master-data'))
            ->delete(route('hris.positions.destroy', $position))
            ->assertRedirect(route('hris.employees.master-data'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('positions', ['id' => $position->id]);
    }

    public function test_position_with_employees_or_child_positions_cannot_be_deleted(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $division = Division::factory()->create(['user_id' => $owner->id]);

        $occupiedPosition = Position::factory()->create([
            'user_id' => $owner->id,
            'division_id' => $division->id,
        ]);
        Employee::factory()->create([
            'user_id' => $owner->id,
            'division_id' => $division->id,
            'position_id' => $occupiedPosition->id,
        ]);

        $this->actingAs($owner)
            ->from(route('hris.employees.master-data'))
            ->delete(route('hris.positions.destroy', $occupiedPosition))
            ->assertRedirect(route('hris.employees.master-data'))
            ->assertSessionHasErrors(['position_delete']);

        $this->assertDatabaseHas('positions', ['id' => $occupiedPosition->id]);

        $parentPosition = Position::factory()->create([
            'user_id' => $owner->id,
            'division_id' => $division->id,
            'level' => '2',
        ]);
        Position::factory()->create([
            'user_id' => $owner->id,
            'division_id' => $division->id,
            'parent_position_id' => $parentPosition->id,
            'level' => '4',
        ]);

        $this->actingAs($owner)
            ->from(route('hris.employees.master-data'))
            ->delete(route('hris.positions.destroy', $parentPosition))
            ->assertRedirect(route('hris.employees.master-data'))
            ->assertSessionHasErrors(['position_delete']);

        $this->assertDatabaseHas('positions', ['id' => $parentPosition->id]);
    }

    public function test_master_data_page_exposes_occupancy_and_child_position_counts(): void
    {
        $this->withoutVite();

        $owner = User::factory()->create(['email_verified_at' => now()]);
        $division = Division::factory()->create(['user_id' => $owner->id, 'name' => 'Divisi IT']);
        $parent = Position::factory()->create([
            'user_id' => $owner->id,
            'division_id' => $division->id,
            'name' => 'IT Manager',
            'level' => '2',
        ]);
        Position::factory()->create([
            'user_id' => $owner->id,
            'division_id' => $division->id,
            'parent_position_id' => $parent->id,
            'name' => 'Backend Engineer',
            'level' => '4',
        ]);

        $this->actingAs($owner)
            ->get(route('hris.employees.master-data'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('hris/employees/master-data')
                ->where('divisions.data.0.positions_count', 2)
                ->where('positions.data.0.name', 'IT Manager')
                ->where('positions.data.0.child_positions_count', 1)
            );
    }
}
