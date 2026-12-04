<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
use App\Http\Requests\Hris\StoreDivisionRequest;
use App\Http\Requests\Hris\UpdateDivisionRequest;
use App\Models\Division;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class DivisionController extends Controller
{
    /**
     * Store a newly created division in storage.
     */
    public function store(StoreDivisionRequest $request): RedirectResponse
    {
        Division::create([
            ...$request->validated(),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back();
    }

    /**
     * Update the specified division in storage.
     */
    public function update(UpdateDivisionRequest $request, Division $division): RedirectResponse
    {
        $division->update([
            ...$request->validated(),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back();
    }

    /**
     * Remove the specified division from storage.
     */
    public function destroy(Division $division): RedirectResponse
    {
        $hasEmployees = Employee::withoutGlobalScopes()
            ->where('user_id', $division->user_id)
            ->where('division_id', $division->id)
            ->exists();

        if ($hasEmployees) {
            throw ValidationException::withMessages([
                'division_delete' => 'Divisi tidak bisa dihapus karena masih ada karyawan yang menempati divisi ini.',
            ]);
        }

        if ($division->positions()->exists()) {
            throw ValidationException::withMessages([
                'division_delete' => 'Divisi tidak bisa dihapus karena masih memiliki jabatan.',
            ]);
        }

        $division->delete();

        return back()->with('success', 'Divisi berhasil dihapus.');
    }
}
