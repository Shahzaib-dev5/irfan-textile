<?php

namespace App\Modules\Core\Services;

use App\Models\CompanySetting;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Str;

class TransactionDocumentRenderer
{
    public function render(array $data, bool $printable, bool $inline = false)
    {
        $document = $data['document'];
        $data['companyContacts'] = $this->companyContacts();
        $data['printable'] = $printable;
        if ($data['printable']) {
            return response()->view('module.core::documents.transaction', $data)->header('Cache-Control', 'private, no-store');
        }
        $reference = $document->number ?? 'Draft #'.$document->id;
        $filename = Str::slug($data['title']).'-'.($document->number ? Str::slug($document->number) : 'draft-'.$document->id).'.pdf';

        return $this->pdf(view('module.core::documents.transaction', $data)->render(), $filename, $inline, ($data['directSaleInvoice'] ?? false) ? null : $reference);
    }

    public function companyContacts(): array
    {
        return CompanySetting::query()->where('setting_key', 'company.invoice_contacts')->first()?->value_json['contacts'] ?? [];
    }

    public function pdf(string $html, string $filename, bool $inline = false, ?string $reference = null)
    {
        $directory = storage_path('framework/cache/document-pdf');
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
        $options = new Options([
            'isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false,
            'chroot' => $directory, 'tempDir' => $directory, 'fontCache' => $directory,
            'defaultFont' => 'DejaVu Sans', 'isFontSubsettingEnabled' => true,
        ]);
        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();
        $canvas = $pdf->getCanvas();
        if ($reference !== null) {
            $canvas->page_text(28, 815, $reference, $pdf->getFontMetrics()->getFont('DejaVu Sans'), 8, [0.4, 0.4, 0.4]);
        }
        $canvas->page_text(430, 815, 'Page {PAGE_NUM} of {PAGE_COUNT}', $pdf->getFontMetrics()->getFont('DejaVu Sans'), 8, [0.4, 0.4, 0.4]);
        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf', 'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
