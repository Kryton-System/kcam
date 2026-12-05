<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Payments\Models\Receipt;
use App\Support\Enums\PaymentStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    /**
     * Printable money receipt with an office copy and a guardian copy on one A4 page.
     */
    public function show(Request $request, Receipt $receipt): View
    {
        $receipt->load([
            'payment.collector',
            'payment.invoice.items.feeHead',
            'payment.invoice.student.primaryGuardian',
            'payment.invoice.student.currentEnrollment.schoolClass',
            'payment.invoice.student.currentEnrollment.section',
        ]);

        $payment = $receipt->payment;
        $invoice = $payment->invoice;

        $paidBefore = (int) $invoice->payments()
            ->where('status', PaymentStatus::Completed->value)
            ->where('id', '<', $payment->id)
            ->sum('amount');

        return view('fees.receipt', [
            'receipt' => $receipt,
            'payment' => $payment,
            'invoice' => $invoice,
            'student' => $invoice->student,
            'school' => $request->user()->school,
            'paidBefore' => $paidBefore,
            'balance' => max(0, (int) $invoice->total - $paidBefore - (int) $payment->amount),
            'autoPrint' => $request->boolean('print'),
        ]);
    }
}
