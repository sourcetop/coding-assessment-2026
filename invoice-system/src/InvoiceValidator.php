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
}
