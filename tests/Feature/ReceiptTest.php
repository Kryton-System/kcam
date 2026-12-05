<?php

declare(strict_types=1);

use App\Domain\Fees\Models\Invoice;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Models\Receipt;
use App\Domain\School\Models\School;
use App\Domain\Student\Models\Student;
use App\Models\User;
use App\Support\Enums\UserRole;
use App\Support\Helpers\AmountInWords;
use App\Support\Tenancy\CurrentSchool;
use Database\Seeders\RoleAndPermissionSeeder;

beforeEach(function (): void {
    $this->seed(RoleAndPermissionSeeder::class);
});

function receiptFor(School $school): Receipt
{
    return CurrentSchool::runAs($school->id, function () use ($school): Receipt {
        $student = Student::factory()->create(['school_id' => $school->id]);
        $invoice = Invoice::factory()->create(['school_id' => $school->id, 'student_id' => $student->id, 'total' => 160000, 'paid' => 100000, 'due' => 60000, 'status' => 'partial']);
        $payment = Payment::factory()->create(['school_id' => $school->id, 'invoice_id' => $invoice->id, 'amount' => 100000, 'status' => 'completed']);

        return Receipt::factory()->create(['school_id' => $school->id, 'payment_id' => $payment->id, 'serial_no' => 'REC-2026-00042']);
    });
}

function staffUser(School $school, UserRole $role): User
{
    $user = User::factory()->create(['school_id' => $school->id]);
    $user->forceFill(['role' => $role])->save();

    return $user;
}

it('shows a printable receipt with both copies to fee collectors', function (): void {
    $school = School::factory()->create(['name' => 'Green Valley Kindergarten']);
    $receipt = receiptFor($school);

    $this->actingAs(staffUser($school, UserRole::Accountant))
        ->get(route('fees.receipts.show', $receipt))
        ->assertOk()
        ->assertSee('REC-2026-00042')
        ->assertSee('Green Valley Kindergarten')
        ->assertSee('Taka One Thousand Only')
        ->assertSee(__('documents.receipt.office_copy'))
        ->assertSee(__('documents.receipt.guardian_copy'));
});

it('refuses receipts to teachers and to other schools', function (): void {
    $school = School::factory()->create();
    $receipt = receiptFor($school);

    $this->actingAs(staffUser($school, UserRole::Teacher))
        ->get(route('fees.receipts.show', $receipt))
        ->assertForbidden();

    $this->actingAs(staffUser(School::factory()->create(), UserRole::Accountant))
        ->get(route('fees.receipts.show', $receipt))
        ->assertNotFound();
});

it('writes taka amounts in words with lakh and crore', function (int $poisha, string $words): void {
    expect(AmountInWords::taka($poisha))->toBe($words);
})->with([
    [160000, 'Taka One Thousand Six Hundred Only'],
    [12550050, 'Taka One Lakh Twenty Five Thousand Five Hundred and Poisha Fifty Only'],
    [2500000000, 'Taka Two Crore Fifty Lakh Only'],
    [0, 'Taka Zero Only'],
]);
