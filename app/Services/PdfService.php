<?php

namespace App\Services;

use App\Models\Invoice;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

class PdfService
{
    public function invoice(Invoice $invoice): string
    {
        $invoice->loadMissing(['entity', 'customer', 'transaction.items', 'transaction.account']);

        return $this->render('pdf.invoice', [
            'invoice' => $invoice,
            'logoDataUri' => $this->logoDataUri($invoice->entity?->logo_path),
            'currencySymbol' => $this->currencySymbol($invoice->transaction?->currency ?? 'EUR'),
        ]);
    }

    public function report(array $report, ?string $entityName = null): string
    {
        return $this->render('pdf.report', [
            'report' => $report,
            'entityName' => $entityName,
            'currencySymbol' => $this->currencySymbol($report['currency'] ?? 'EUR'),
        ], 'landscape');
    }

    public function storeInvoice(Invoice $invoice, string $disk = 'local'): string
    {
        $year = $invoice->invoice_date?->format('Y') ?? now()->format('Y');
        $safeNumber = Str::slug($invoice->invoice_number) ?: 'invoice-'.$invoice->id;
        $path = "invoices/{$year}/{$invoice->id}-{$safeNumber}.pdf";
        Storage::disk($disk)->put($path, $this->invoice($invoice));

        $invoice->forceFill(['pdf_disk' => $disk, 'pdf_path' => $path])->save();

        return $path;
    }

    private function render(string $view, array $data, string $orientation = 'portrait'): string
    {
        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(View::make($view, $data)->render(), 'UTF-8');
        $dompdf->setPaper('A4', $orientation);
        $dompdf->render();

        return $dompdf->output();
    }

    private function logoDataUri(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        foreach (['public', 'local'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                $contents = Storage::disk($disk)->get($path);
                $mime = Storage::disk($disk)->mimeType($path) ?: 'image/png';

                return 'data:'.$mime.';base64,'.base64_encode($contents);
            }
        }

        $publicPath = public_path(ltrim($path, '/\\'));
        if (is_file($publicPath)) {
            return 'data:'.(mime_content_type($publicPath) ?: 'image/png').';base64,'.base64_encode((string) file_get_contents($publicPath));
        }

        return null;
    }

    private function currencySymbol(string $currency): string
    {
        return match (strtoupper($currency)) {
            'EUR' => '€',
            'GBP' => '£',
            'USD' => '$',
            'INR' => '₹',
            default => strtoupper($currency).' ',
        };
    }
}
