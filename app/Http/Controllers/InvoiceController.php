<?php

namespace App\Http\Controllers;

use App\Mail\InvoiceMail;
use App\Models\Invoice;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class InvoiceController extends Controller
{
    public function show(Invoice $invoice)
    {
        $this->authorizeEntityId($invoice->entity_id);

        return view('invoices.show', ['invoice' => $invoice->load(['entity', 'customer', 'transaction.items', 'transaction.account'])]);
    }

    public function download(Invoice $invoice, PdfService $pdf)
    {
        $this->authorizeEntityId($invoice->entity_id);
        $path = $pdf->storeInvoice($invoice);

        return Storage::disk('local')->download($path, $invoice->invoice_number.'.pdf', ['Content-Type' => 'application/pdf']);
    }

    public function email(Request $request, Invoice $invoice, PdfService $pdf)
    {
        $this->authorizeEntityId($invoice->entity_id);
        $invoice->loadMissing(['entity', 'customer', 'transaction.items']);
        $validated = $request->validate(['email' => ['nullable', 'email:rfc', 'max:255']]);
        $recipient = $validated['email'] ?? $invoice->email_to ?? $invoice->customer?->email;
        abort_if(! $recipient, 422, 'The invoice customer does not have an email address.');

        $contents = $pdf->invoice($invoice);
        Mail::to($recipient)->send(new InvoiceMail($invoice, $contents));
        $pdf->storeInvoice($invoice);
        $invoice->update([
            'email_to' => $recipient,
            'sent_at' => now(),
            'status' => in_array($invoice->status, ['paid', 'cancelled'], true) ? $invoice->status : 'sent',
        ]);

        return back()->with('success', 'Invoice emailed to '.$recipient.'.');
    }
}
