<?php

require_once __DIR__ . '/InvoiceCalculator.php';

use Dompdf\Dompdf;
use Dompdf\Options;

class PDFGenerator
{
    public function generatePDF($invoice)
    {
        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $dompdf = new Dompdf($options);

        $html = $this->generateHTML($invoice);

        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $outDir = __DIR__ . '/../data/pdfs';
        if (!is_dir($outDir)) {
            mkdir($outDir, 0777, true);
        }

        $filePath = $outDir . '/invoice_' . $invoice->getId() . '.pdf';
        file_put_contents($filePath, $dompdf->output());

        return $filePath;
    }

    private function generateHTML($invoice)
    {
        $subtotal = (float) $invoice->getSubtotal();
        $discount = (float) $invoice->getDiscount();
        $grandTotal = (float) $invoice->getTotal();

        $html = '<html><head><meta charset="utf-8"><title>Invoice</title></head><body>';
        $html .= '<h1>Invoice #' . htmlspecialchars($invoice->getId()) . '</h1>';
        $html .= '<p>Customer: ' . htmlspecialchars($invoice->getCustomer()) . '</p>';

        $html .= '<table width="100%" border="1" cellspacing="0" cellpadding="6">';
        $html .= '<tr><th align="left">Item</th><th align="right">Price</th><th align="right">Qty</th><th align="right">Total</th></tr>';

        foreach ($invoice->getItems() as $item) {
            $qty = isset($item['quantity']) ? (int) $item['quantity'] : (int) ($item['qty'] ?? 0);
            $lineTotal = InvoiceCalculator::calculateLineItem($item);

            $html .= '<tr>';
            $html .= '<td>' . htmlspecialchars((string) ($item['name'] ?? '')) . '</td>';
            $html .= '<td align="right">' . InvoiceCalculator::formatCurrency($item['price'] ?? 0) . '</td>';
            $html .= '<td align="right">' . $qty . '</td>';
            $html .= '<td align="right">' . InvoiceCalculator::formatCurrency($lineTotal) . '</td>';
            $html .= '</tr>';
        }

        $html .= '</table>';

        // Totals section
        $html .= '<table width="100%" cellspacing="0" cellpadding="6" style="margin-top:10px;">';
        $html .= '<tr><td align="right"><strong>Subtotal:</strong></td><td align="right" width="160">' . InvoiceCalculator::formatCurrency($subtotal) . '</td></tr>';
        $html .= '<tr><td align="right"><strong>Discount:</strong></td><td align="right" width="160">-' . InvoiceCalculator::formatCurrency($discount) . '</td></tr>';
        $html .= '<tr><td align="right"><strong>Total:</strong></td><td align="right" width="160">' . InvoiceCalculator::formatCurrency($grandTotal) . '</td></tr>';
        $html .= '</table>';

        $html .= '</body></html>';

        return $html;
    }


    public function exportHTML($invoice)
    {
        $html = $this->generateHTML($invoice);
        $filename = 'invoice_' . $invoice->getId() . '.html';
        file_put_contents($filename, $html);
        return $filename;
    }
}
