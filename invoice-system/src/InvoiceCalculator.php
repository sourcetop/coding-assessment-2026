<?php

class InvoiceCalculator
{
    public static function calculateTax($subtotal, $region = 'US-CA')
    {
        $taxData = json_decode(file_get_contents('data/tax_rates.json'), true);
        if (!is_array($taxData)) {
            throw new Exception("Invalid tax_rates.json");
        }

        $parts = explode('-', $region, 2);
        $country = $parts[0] ?? 'US';
        $state = $parts[1] ?? 'default';

        if (isset($taxData[$country][$state])) {
            $taxRate = (float) $taxData[$country][$state];
        } else {
            $taxRate = isset($taxData[$country]['default']) ? (float) $taxData[$country]['default'] : 0.0;
        }

        return (float) $subtotal * $taxRate;
    }

    public static function applyBusinessRules($invoice)
    {
        $discountableSubtotal = 0.0;

        foreach ($invoice->getItems() as $item) {
            $lineTotal = (float) $item['price'] * (int) $item['qty'];

            $isSale = isset($item['sale']) ? (bool) $item['sale'] : false;

            if (!$isSale) {
                $discountableSubtotal += $lineTotal;
            }
        }

        if ($discountableSubtotal > 1000) {
            $invoice->setDiscountAmount($discountableSubtotal * 0.05);
        } else {
            $invoice->setDiscountAmount(0);
        }

        return $invoice;
    }

    public static function calculateLineItem($item)
    {
        $price = (float) ($item['price'] ?? 0);
        $quantity = isset($item['quantity']) ? (int) $item['quantity'] : (int) ($item['qty'] ?? 0);
        return $price * $quantity;
    }

    public static function formatCurrency($amount)
    {
        return '$' . number_format((float) $amount, 2);
    }

    public static function validateInvoice($invoice)
    {
        $errors = [];

        if (trim((string) $invoice->getCustomer()) === '') {
            $errors[] = "Customer name cannot be empty.";
        }

        if (count($invoice->getItems()) === 0) {
            $errors[] = "At least one item must be added to the invoice.";
        }

        foreach ($invoice->getItems() as $item) {
            if (isset($item['price']) && $item['price'] < 0) {
                $errors[] = "Price cannot be negative for item: " . ($item['name'] ?? '');
            }
            if (isset($item['qty']) && $item['qty'] < 0) {
                $errors[] = "Quantity cannot be negative for item: " . ($item['name'] ?? '');
            }
        }

        return $errors;
    }
}
