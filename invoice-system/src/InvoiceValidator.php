<?php

class InvoiceValidator
{
    public static function customerName(string $name): string
    {
        $name = trim($name);

        if ($name === '') {
            throw new Exception("Customer name cannot be empty");
        }

        $name = preg_replace('/\s+/', ' ', $name);

        if (mb_strlen($name) > 100) {
            throw new Exception("Customer name is too long");
        }

        return $name;
    }

    public static function validateItem($name, $price, $qty): array
    {
        $name = trim((string) $name);

        if ($name === '') {
            throw new Exception("Item name cannot be empty");
        }
        if (!is_numeric($price) || (float) $price < 0) {
            throw new Exception("Price must be a non-negative number");
        }
        if (!is_numeric($qty) || (int) $qty <= 0) {
            throw new Exception("Quantity must be a positive integer");
        }
        return [
            'name' => $name,
            'price' => (float) $price,
            'qty' => (int) $qty,
        ];
    }
}
