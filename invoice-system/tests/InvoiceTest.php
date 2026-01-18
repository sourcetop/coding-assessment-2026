<?php

require_once __DIR__ . '/../src/Invoice.php';
require_once __DIR__ . '/../src/InvoiceCalculator.php';
require_once __DIR__ . '/../src/PDFGenerator.php';

class InvoiceTest
{
    private $testsPassed = 0;
    private $testsFailed = 0;
    private $failures = [];

    public function runAll()
    {
        echo "Running Invoice Tests...\n";
        echo str_repeat("=", 50) . "\n\n";

        $this->test_customer_name_trim();
        $this->test_customer_name_empty_throws();
        $this->test_create_invoice();
        $this->test_invoice_id();
        $this->test_calculate_total();
        $this->test_add_multiple_items();
        $this->test_apply_discount();
        $this->test_business_rules_discount();

        $this->test_tax_calculation();

        $this->test_validate_invoice();

        $this->test_pdf_generation();
        $this->test_save_and_load();

        echo "\n" . str_repeat("=", 50) . "\n";
        echo "Tests Passed: " . $this->testsPassed . "\n";
        echo "Tests Failed: " . $this->testsFailed . "\n";

        if ($this->testsFailed > 0) {
            echo "\nFailures:\n";
            foreach ($this->failures as $failure) {
                echo "  - " . $failure . "\n";
            }
        }

        return $this->testsFailed === 0;
    }

    private function assert($condition, $testName, $message)
    {
        if ($condition) {
            $this->testsPassed++;
            echo "✓ " . $testName . "\n";
        } else {
            $this->testsFailed++;
            echo "✗ " . $testName . " - " . $message . "\n";
            $this->failures[] = $testName . ": " . $message;
        }
    }

    private function assertFloatEquals($actual, $expected, $testName, $message, $eps = 0.00001)
    {
        $this->assert(
            abs((float) $actual - (float) $expected) < $eps,
            $testName,
            $message . " (expected " . number_format($expected, 2) . ", got " . number_format($actual, 2) . ")"
        );
    }

    private function test_customer_name_trim()
    {
        $invoice = new Invoice("   Test Customer   ");
        $this->assert(
            $invoice->getCustomer() === "Test Customer",
            "test_customer_name_trim",
            "Customer name should be trimmed"
        );
    }

    private function test_customer_name_empty_throws()
    {
        try {
            new Invoice("   ");
            $this->assert(false, "test_customer_name_empty_throws", "Expected exception for empty customer name");
        } catch (Exception $e) {
            $this->assert(true, "test_customer_name_empty_throws", "OK");
        }
    }

    private function test_create_invoice()
    {
        $invoice = new Invoice("Test Customer");
        $this->assert(
            $invoice->getCustomer() === "Test Customer",
            "test_create_invoice",
            "Customer name should match"
        );
    }

    private function test_invoice_id(): void
    {
        $invoice1 = new Invoice("Customer 1");
        $invoice2 = new Invoice("Customer 2");

        $id1 = $invoice1->getId();
        $id2 = $invoice2->getId();

        $idRegex = '/^INV-[0-9A-Z]+$/';

        $this->assert(
            !empty($id1) && preg_match($idRegex, $id1) === 1,
            "test_invoice_id - format",
            "Invoice ID should match INV-<BASE36>, got: " . $id1
        );

        $this->assert(
            $id1 !== $id2,
            "test_invoice_id - unique",
            "Invoice IDs should be unique but both were: " . $id1
        );
    }

    private function test_calculate_total()
    {
        $invoice = new Invoice("Test Customer");
        $invoice->addItem("Test Item", 10.00, 2);

        $this->assertFloatEquals(
            $invoice->getTotal(),
            20.00,
            "test_calculate_total",
            "Total should be 20.00"
        );
    }

    private function test_add_multiple_items()
    {
        $invoice = new Invoice("Test Customer");
        $invoice->addItem("Item 1", 10.00, 2);
        $invoice->addItem("Item 2", 15.00, 3);
        $invoice->addItem("Item 3", 5.00, 1);

        $this->assertFloatEquals(
            $invoice->getTotal(),
            70.00,
            "test_add_multiple_items",
            "Total should be 70.00"
        );
    }

    private function test_apply_discount()
    {
        $invoice = new Invoice("Discount Customer");
        $invoice->addItem("A", 100.00, 2); // subtotal 200
        $invoice->applyDiscount(10);       // 10% => 20

        $this->assertFloatEquals(
            $invoice->getDiscount(),
            20.00,
            "test_apply_discount - discount amount",
            "Discount should be 20.00"
        );

        $this->assertFloatEquals(
            $invoice->getTotal(),
            180.00,
            "test_apply_discount - total",
            "Total should be 180.00"
        );
    }

    private function test_business_rules_discount()
    {
        $invoice = new Invoice("Business Rules Customer");
        $invoice->addItem("Service", 1200.00, 1); // discountable 1200

        InvoiceCalculator::applyBusinessRules($invoice); // 5% => 60

        $this->assertFloatEquals(
            $invoice->getDiscount(),
            60.00,
            "test_business_rules_discount - discount amount",
            "Discount should be 60.00"
        );

        $this->assertFloatEquals(
            $invoice->getTotal(),
            1140.00,
            "test_business_rules_discount - total",
            "Total should be 1140.00"
        );
    }

    private function test_tax_calculation()
    {
        $subtotal = 100.00;

        $regions = [
            'US-CA' => 0.0725,
            'US-NY' => 0.08,
            'CA-ON' => 0.13,
            'EU-DE' => 0.19
        ];

        foreach ($regions as $region => $rate) {
            $expected = $subtotal * $rate;
            $tax = InvoiceCalculator::calculateTax($subtotal, $region);

            $this->assertFloatEquals(
                $tax,
                $expected,
                "test_tax_calculation - $region",
                "Tax should match JSON rate"
            );
        }
    }

    private function test_validate_invoice()
    {
        try {
            $invoice2 = new Invoice("Customer 2");
            $invoice2->addItem("Item B", -10.00, 2);
            $this->assert(false, "test_validate_invoice - Negative price", "Expected exception");
        } catch (Exception $e) {
            $this->assert(true, "test_validate_invoice - Negative price", "OK");
        }

        try {
            $invoice3 = new Invoice("Customer 3");
            $invoice3->addItem("Item C", 20.00, -3);
            $this->assert(false, "test_validate_invoice - Negative quantity", "Expected exception");
        } catch (Exception $e) {
            $this->assert(true, "test_validate_invoice - Negative quantity", "OK");
        }

        $invoice4 = new Invoice("Customer 4");
        $errors4 = InvoiceCalculator::validateInvoice($invoice4);
        $this->assert(
            count($errors4) === 1 && $errors4[0] === "At least one item must be added to the invoice.",
            "test_validate_invoice - No items",
            "Should fail because no items are added"
        );

        $invoice5 = new Invoice("Customer 5");
        $invoice5->addItem("Item D", 15.00, 2);
        $errors5 = InvoiceCalculator::validateInvoice($invoice5);
        $this->assert(
            empty($errors5),
            "test_validate_invoice - Valid invoice",
            "Validation should pass"
        );
    }


    private function test_pdf_generation()
    {
        $invoice = new Invoice("PDF Customer");
        $invoice->addItem("Item 1", 10.00, 2);
        $invoice->addItem("Item 2", 5.00, 1);

        // add discount
        $invoice->setDiscountAmount(2.00);

        $pdfGen = new PDFGenerator();
        $pdfPath = $pdfGen->generatePDF($invoice);

        $this->assert(
            file_exists($pdfPath),
            "test_pdf_generation - file exists",
            "PDF file was not created at: " . $pdfPath
        );

        $this->assert(
            filesize($pdfPath) > 0,
            "test_pdf_generation - file not empty",
            "PDF file is empty: " . $pdfPath
        );

        $start = file_get_contents($pdfPath, false, null, 0, 4);
        $this->assert(
            $start === "%PDF",
            "test_pdf_generation - pdf signature",
            "File is not a valid PDF: " . $pdfPath
        );
    }


    private function test_save_and_load()
    {
        $testFile = __DIR__ . '/../data/test_invoices.json';

        // Reset file without unlink
        $dir = dirname($testFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        file_put_contents($testFile, "[]");

        $invoice1 = new Invoice("Customer 1");
        $invoice1->addItem("Item A", 100.00, 1);
        $invoice1->setDiscountAmount(2.00);
        $invoice1->saveToFile($testFile);

        $invoice2 = new Invoice("Customer 2");
        $invoice2->addItem("Item B", 200.00, 1);
        $invoice2->setDiscountAmount(2.00);
        $invoice2->saveToFile($testFile);

        $contents = file_get_contents($testFile);
        $decoded = json_decode($contents, true);

        $this->assert(
            is_array($decoded) &&
            isset($decoded[0]['subtotal'], $decoded[0]['discount'], $decoded[0]['total']) &&
            isset($decoded[1]['subtotal'], $decoded[1]['discount'], $decoded[1]['total']),
            "test_save_and_load - subtotal/discount/total fields exist",
            "Saved JSON should contain subtotal, discount, total for each invoice"
        );

        $this->assertFloatEquals((float) $decoded[0]['subtotal'], 100.00, "test_save_and_load - invoice1 subtotal", "Invoice1 subtotal should be 100.00");
        $this->assertFloatEquals((float) $decoded[0]['discount'], 2.00, "test_save_and_load - invoice1 discount", "Invoice1 discount should be 2.00");
        $this->assertFloatEquals((float) $decoded[0]['total'], 98.00, "test_save_and_load - invoice1 total", "Invoice1 total should be 98.00");

        $this->assertFloatEquals((float) $decoded[1]['subtotal'], 200.00, "test_save_and_load - invoice2 subtotal", "Invoice2 subtotal should be 200.00");
        $this->assertFloatEquals((float) $decoded[1]['discount'], 2.00, "test_save_and_load - invoice2 discount", "Invoice2 discount should be 2.00");
        $this->assertFloatEquals((float) $decoded[1]['total'], 198.00, "test_save_and_load - invoice2 total", "Invoice2 total should be 198.00");

        try {
            $loaded = Invoice::loadFromFile($invoice1->getId(), $testFile);
            $this->assert(
                $loaded->getCustomer() === "Customer 1",
                "test_save_and_load - load invoice1",
                "Should be able to load first invoice"
            );
        } catch (Exception $e) {
            $this->assert(false, "test_save_and_load - load invoice1", "Failed to load invoice: " . $e->getMessage());
        }

        // no unlink at end
    }
}

if (basename(__FILE__) === basename($_SERVER['PHP_SELF'])) {
    $test = new InvoiceTest();
    $success = $test->runAll();
    exit($success ? 0 : 1);
}
