<?php

namespace Tests\Feature\Hris;

use App\Models\Employee;
use App\Models\EmployeeBankAccount;
use App\Models\ReimbursementRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ReimbursementTest extends TestCase
{
    use RefreshDatabase;

    public function test_multiple_receipts_are_saved_and_listed_and_invalid_batch_creates_nothing(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $user = User::factory()->create(['role' => 'user', 'parent_user_id' => $owner->id]);
        $employee = Employee::factory()->create(['user_id' => $owner->id, 'email' => $user->email]);
        $user->update(['employee_id' => $employee->id]);
        $payload = ['category' => 'Others', 'title' => 'Nota perjalanan', 'description' => 'PDF dan foto', 'amount' => 100000];
        $this->actingAs($user)->postJson('/portal/api/reimbursements', $payload + ['receipts' => [
            UploadedFile::fake()->create('gabungan.pdf', 2048, 'application/pdf'),
            UploadedFile::fake()->image('makan.jpg'),
        ]])->assertCreated()->assertJsonCount(2, 'data.attachments');
        $record = ReimbursementRequest::query()->sole();
        foreach ($record->attachments as $file) {
            Storage::disk('public')->assertExists($file['path']);
        }
        $this->getJson('/portal/api/reimbursements')->assertOk()->assertJsonCount(2, 'data.items.0.attachments');
        $this->postJson('/portal/api/reimbursements', $payload + ['receipts' => [
            UploadedFile::fake()->image('valid.jpg'),
            UploadedFile::fake()->create('besar.pdf', 2049, 'application/pdf'),
        ]])->assertUnprocessable()->assertJsonValidationErrors('receipts.1');
        $this->assertDatabaseCount('reimbursement_requests', 1);
        $this->assertCount(2, Storage::disk('public')->allFiles('reimbursements/receipts'));
    }

    public function test_pdf_receipt_is_accepted_up_to_two_megabytes_and_oversized_or_unsupported_files_are_rejected(): void
    {
        Storage::fake('public');
        $company = User::factory()->create();
        $user = User::factory()->create(['role' => 'user', 'parent_user_id' => $company->id]);
        $employee = Employee::factory()->create(['user_id' => $company->id, 'email' => $user->email]);
        $user->update(['employee_id' => $employee->id]);
        $payload = ['category' => 'Others', 'title' => 'Kumpulan nota', 'description' => 'Beberapa nota dalam satu PDF', 'amount' => 250000];

        $this->actingAs($user)->postJson('/portal/api/reimbursements', $payload + [
            'receipt' => UploadedFile::fake()->create('nota.pdf', 2048, 'application/pdf'),
        ])->assertCreated();
        $record = ReimbursementRequest::query()->sole();
        $this->assertSame('nota.pdf', $record->receipt_original_name);
        Storage::disk('public')->assertExists($record->receipt_path);

        foreach ([
            UploadedFile::fake()->create('besar.pdf', 2049, 'application/pdf'),
            UploadedFile::fake()->create('nota.txt', 1, 'text/plain'),
            UploadedFile::fake()->image('besar.jpg')->size(5121),
        ] as $file) {
            $this->postJson('/portal/api/reimbursements', $payload + ['receipt' => $file])
                ->assertUnprocessable()->assertJsonValidationErrors('receipt');
        }
        $this->assertDatabaseCount('reimbursement_requests', 1);
    }

    public function test_employee_can_submit_reimbursement_with_category_and_default_primary_bank_account(): void
    {
        Storage::fake('public');

        $company = User::factory()->create(['role' => 'user']);
        $employeeUser = User::factory()->create([
            'role' => 'user',
            'parent_user_id' => $company->id,
        ]);
        $employee = Employee::factory()->create([
            'user_id' => $company->id,
            'email' => $employeeUser->email,
        ]);

        $primaryBank = EmployeeBankAccount::create([
            'user_id' => $company->id,
            'employee_id' => $employee->id,
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'account_holder_name' => 'Budi Santoso',
            'is_primary' => true,
        ]);

        $secondaryBank = EmployeeBankAccount::create([
            'user_id' => $company->id,
            'employee_id' => $employee->id,
            'bank_name' => 'Mandiri',
            'account_number' => '9876543210',
            'account_holder_name' => 'Budi Santoso',
            'is_primary' => false,
        ]);

        $file = UploadedFile::fake()->image('nota.jpg');

        $response = $this->actingAs($employeeUser)->postJson('/portal/api/reimbursements', [
            'category' => 'Travels',
            'title' => 'Bensin Luar Kota',
            'description' => 'Perjalanan dinas ke Bandung',
            'amount' => 250000,
            'receipt' => $file,
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('reimbursement_requests', [
            'employee_id' => $employee->id,
            'category' => 'Travels',
            'employee_bank_account_id' => $primaryBank->id,
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'title' => 'Bensin Luar Kota',
            'amount' => 250000,
            'status' => 'pending',
        ]);
    }

    public function test_employee_can_choose_specific_bank_account(): void
    {
        Storage::fake('public');

        $company = User::factory()->create(['role' => 'user']);
        $employeeUser = User::factory()->create([
            'role' => 'user',
            'parent_user_id' => $company->id,
        ]);
        $employee = Employee::factory()->create([
            'user_id' => $company->id,
            'email' => $employeeUser->email,
        ]);

        $primaryBank = EmployeeBankAccount::create([
            'user_id' => $company->id,
            'employee_id' => $employee->id,
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'account_holder_name' => 'Budi Santoso',
            'is_primary' => true,
        ]);

        $secondaryBank = EmployeeBankAccount::create([
            'user_id' => $company->id,
            'employee_id' => $employee->id,
            'bank_name' => 'Mandiri',
            'account_number' => '9876543210',
            'account_holder_name' => 'Budi Santoso',
            'is_primary' => false,
        ]);

        $file = UploadedFile::fake()->image('nota_meals.png');

        $response = $this->actingAs($employeeUser)->postJson('/portal/api/reimbursements', [
            'category' => 'Meals',
            'employee_bank_account_id' => $secondaryBank->id,
            'title' => 'Makan Siang Klien',
            'description' => 'Meeting dengan vendor',
            'amount' => 150000,
            'receipt' => $file,
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('reimbursement_requests', [
            'employee_id' => $employee->id,
            'category' => 'Meals',
            'employee_bank_account_id' => $secondaryBank->id,
            'bank_name' => 'Mandiri',
            'account_number' => '9876543210',
            'amount' => 150000,
        ]);
    }

    public function test_admin_can_filter_by_status_and_category(): void
    {
        $this->withoutVite();

        $company = User::factory()->create([
            'email_verified_at' => now(),
            'role' => 'superadmin',
        ]);
        $employee = Employee::factory()->create(['user_id' => $company->id]);

        $req1 = ReimbursementRequest::create([
            'user_id' => $company->id,
            'employee_id' => $employee->id,
            'category' => 'Travels',
            'title' => 'Tiket Kereta',
            'description' => 'Dinas',
            'amount' => 300000,
            'status' => 'pending',
            'created_at' => now(),
        ]);

        $req2 = ReimbursementRequest::create([
            'user_id' => $company->id,
            'employee_id' => $employee->id,
            'category' => 'Supplies',
            'title' => 'Beli Kertas & Tinta',
            'description' => 'ATK',
            'amount' => 120000,
            'status' => 'approved',
            'created_at' => now(),
        ]);

        // Filter status approved
        $response = $this->actingAs($company)->get('/hris/reimbursements?status=approved');
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('hris/reimbursements/index')
            ->has('requests.data', 1)
            ->where('requests.data.0.id', $req2->id)
        );

        // Filter category Travels
        $response = $this->actingAs($company)->get('/hris/reimbursements?category=Travels');
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('hris/reimbursements/index')
            ->has('requests.data', 1)
            ->where('requests.data.0.id', $req1->id)
        );
    }

    public function test_export_excludes_rejected_and_adds_sum_at_top_of_nominal(): void
    {
        $this->withoutVite();

        $company = User::factory()->create([
            'email_verified_at' => now(),
            'role' => 'superadmin',
        ]);
        $employee = Employee::factory()->create(['user_id' => $company->id]);

        $req1 = ReimbursementRequest::create([
            'user_id' => $company->id,
            'employee_id' => $employee->id,
            'category' => 'Travels',
            'title' => 'Bensin',
            'description' => 'Perjalanan',
            'amount' => 200000,
            'status' => 'approved',
            'created_at' => now(),
        ]);

        $req2 = ReimbursementRequest::create([
            'user_id' => $company->id,
            'employee_id' => $employee->id,
            'category' => 'Meals',
            'title' => 'Makan',
            'description' => 'Makan',
            'amount' => 100000,
            'status' => 'pending',
            'created_at' => now(),
        ]);

        $reqRejected = ReimbursementRequest::create([
            'user_id' => $company->id,
            'employee_id' => $employee->id,
            'category' => 'Others',
            'title' => 'Ditolak',
            'description' => 'Tidak valid',
            'amount' => 500000,
            'status' => 'rejected',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($company)->get('/hris/reimbursements/export');
        $response->assertOk();

        // Capture exported stream
        ob_start();
        $response->sendContent();
        $content = ob_get_clean();

        $tempFile = tempnam(sys_get_temp_dir(), 'reimb_export_');
        file_put_contents($tempFile, $content);

        $spreadsheet = IOFactory::load($tempFile);
        $sheet = $spreadsheet->getActiveSheet();

        // Row 1 should have TOTAL NOMINAL in J1 and SUM formula in K1
        $this->assertEquals('TOTAL NOMINAL:', $sheet->getCell('J1')->getValue());
        $this->assertStringContainsString('=SUM(K3:K', (string) $sheet->getCell('K1')->getValue());

        // Row 2 is headers
        $this->assertEquals('ID', $sheet->getCell('A2')->getValue());
        $this->assertEquals('Kategori', $sheet->getCell('E2')->getValue());
        $this->assertEquals('Nominal', $sheet->getCell('K2')->getValue());

        // Row 3 & 4 are data
        $row3Title = $sheet->getCell('I3')->getValue();
        $row4Title = $sheet->getCell('I4')->getValue();
        $titles = [$row3Title, $row4Title];

        $this->assertContains('Bensin', $titles);
        $this->assertContains('Makan', $titles);
        $this->assertNotContains('Ditolak', $titles);

        // Row 5 should be empty because rejected is omitted
        $this->assertNull($sheet->getCell('A5')->getValue());

        @unlink($tempFile);
    }

    public function test_reimbursements_shortcut_redirects_to_hris_reimbursements(): void
    {
        $response = $this->get('/reimbursements');
        $response->assertRedirect('/hris/reimbursements');
    }

    public function test_admin_can_view_reimbursements_page(): void
    {
        $this->withoutVite();

        $company = User::factory()->create([
            'email_verified_at' => now(),
            'role' => 'superadmin',
        ]);

        $response = $this->actingAs($company)->get('/hris/reimbursements');
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('hris/reimbursements/index')
            ->has('requests')
            ->has('stats')
        );
    }

    public function test_admin_can_update_status_to_processing_from_approved(): void
    {
        $this->withoutVite();

        $company = User::factory()->create([
            'email_verified_at' => now(),
            'role' => 'superadmin',
        ]);
        $employee = Employee::factory()->create(['user_id' => $company->id]);

        $reimbursement = ReimbursementRequest::create([
            'user_id' => $company->id,
            'employee_id' => $employee->id,
            'title' => 'Biaya Internet',
            'description' => 'Tagihan bulanan',
            'amount' => 500000,
            'status' => 'approved',
            'approved_by' => $company->id,
            'approved_at' => now(),
        ]);

        $response = $this->actingAs($company)->post("/hris/reimbursements/{$reimbursement->id}/status", [
            'status' => 'processing',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Reimbursement diteruskan ke Finance.');

        $this->assertDatabaseHas('reimbursement_requests', [
            'id' => $reimbursement->id,
            'status' => 'processing',
            'processed_by' => $company->id,
        ]);
    }

    public function test_admin_can_update_status_to_processing_from_pending(): void
    {
        $this->withoutVite();

        $company = User::factory()->create([
            'email_verified_at' => now(),
            'role' => 'superadmin',
        ]);
        $employee = Employee::factory()->create(['user_id' => $company->id]);

        $reimbursement = ReimbursementRequest::create([
            'user_id' => $company->id,
            'employee_id' => $employee->id,
            'title' => 'Biaya Transportasi',
            'description' => 'Taksi bandara',
            'amount' => 200000,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($company)->post("/hris/reimbursements/{$reimbursement->id}/status", [
            'status' => 'processing',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Reimbursement diteruskan ke Finance.');

        $this->assertDatabaseHas('reimbursement_requests', [
            'id' => $reimbursement->id,
            'status' => 'processing',
            'approved_by' => $company->id,
            'processed_by' => $company->id,
        ]);
    }

    public function test_update_status_to_processing_is_idempotent(): void
    {
        $this->withoutVite();

        $company = User::factory()->create([
            'email_verified_at' => now(),
            'role' => 'superadmin',
        ]);
        $employee = Employee::factory()->create(['user_id' => $company->id]);

        $reimbursement = ReimbursementRequest::create([
            'user_id' => $company->id,
            'employee_id' => $employee->id,
            'title' => 'Cetak Dokumen',
            'description' => 'Fotokopi',
            'amount' => 50000,
            'status' => 'processing',
            'processed_by' => $company->id,
            'processed_at' => now(),
        ]);

        // Sending processing again should succeed without throwing 422
        $response = $this->actingAs($company)->post("/hris/reimbursements/{$reimbursement->id}/status", [
            'status' => 'processing',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Reimbursement diteruskan ke Finance.');
    }

    public function test_admin_can_update_status_to_paid_and_is_idempotent(): void
    {
        $this->withoutVite();

        $company = User::factory()->create([
            'email_verified_at' => now(),
            'role' => 'superadmin',
        ]);
        $employee = Employee::factory()->create(['user_id' => $company->id]);

        $reimbursement = ReimbursementRequest::create([
            'user_id' => $company->id,
            'employee_id' => $employee->id,
            'title' => 'Makan Siang',
            'description' => 'Traktir vendor',
            'amount' => 150000,
            'status' => 'processing',
            'processed_by' => $company->id,
            'processed_at' => now(),
        ]);

        $response = $this->actingAs($company)->post("/hris/reimbursements/{$reimbursement->id}/status", [
            'status' => 'paid',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Reimbursement ditandai sudah dibayar.');

        $this->assertDatabaseHas('reimbursement_requests', [
            'id' => $reimbursement->id,
            'status' => 'paid',
        ]);

        // Second click / repeat call should also succeed idempotently
        $responseRepeat = $this->actingAs($company)->post("/hris/reimbursements/{$reimbursement->id}/status", [
            'status' => 'paid',
        ]);

        $responseRepeat->assertRedirect();
        $responseRepeat->assertSessionHas('success', 'Reimbursement ditandai sudah dibayar.');
    }

    public function test_cannot_update_status_from_rejected(): void
    {
        $this->withoutVite();

        $company = User::factory()->create([
            'email_verified_at' => now(),
            'role' => 'superadmin',
        ]);
        $employee = Employee::factory()->create(['user_id' => $company->id]);

        $reimbursement = ReimbursementRequest::create([
            'user_id' => $company->id,
            'employee_id' => $employee->id,
            'title' => 'Hotel',
            'description' => 'Hotel pribadi',
            'amount' => 800000,
            'status' => 'rejected',
            'rejection_reason' => 'Tidak sesuai kebijakan',
        ]);

        $response = $this->actingAs($company)->post("/hris/reimbursements/{$reimbursement->id}/status", [
            'status' => 'processing',
        ]);

        $response->assertStatus(422);
    }
}
