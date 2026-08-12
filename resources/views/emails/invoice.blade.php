<p>Hello {{ $invoice->customer?->name ?: 'Customer' }},</p>
<p>Please find invoice <strong>{{ $invoice->invoice_number }}</strong> from {{ $invoice->entity->name }} attached.</p>
<p>Invoice total: <strong>{{ $invoice->transaction->currency }} {{ number_format($invoice->total_amount, 2) }}</strong>.</p>
<p>Regards,<br>{{ $invoice->entity->name }}</p>
