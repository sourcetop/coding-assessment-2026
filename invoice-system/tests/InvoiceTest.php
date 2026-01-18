<?php

/**
 * Basic tests for Invoice system
 *
 * Note: Only had time to write basic tests
 * Need more coverage (edge cases, validation, error handling, etc.)
 * Some tests are failing - not sure if tests are wrong or code is wrong??
 *
 * Run with: php run_tests.php
 */

require_once __DIR__ . '/../src/Invoice.php';
require_once __DIR__ . '/../src/InvoiceCalculator.php';
require_once __DIR__ . '/../src/PDFGenerator.php';

class InvoiceTest
{

    private $testsPassed = 0;
    private $testsFailed = 0;
    private $failures = [];

    /**
     * Run all tests
     */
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

        // $this->test_tax_calculation();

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

    /**
     * Test: Create basic invoice
     * Status: PASSING ✓
     */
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

    /**
     * Test: Calculate total for single item
     * Status: FAILING ✗
     *
     * This test fails because of the qty/quantity mismatch bug
     * The total comes back as 0 instead of expected value
     */
    private function test_calculate_total()
    {
        $invoice = new Invoice("Test Customer");
        $invoice->addItem("Test Item", 10.00, 2);

        $expected = 20.00;
        $actual = $invoice->getTotal();

        $this->assert(
            $actual === $expected,
            "test_calculate_total",
            "Total should be $20.00, got $" . number_format($actual, 2)
        );
    }

    /**
     * Test: Add multiple items and calculate total
     * Status: FAILING ✗
     *
     * Also fails due to the same qty/quantity bug
     */
    private function test_add_multiple_items()
    {
        $invoice = new Invoice("Test Customer");
        $invoice->addItem("Item 1", 10.00, 2);
        $invoice->addItem("Item 2", 15.00, 3);
        $invoice->addItem("Item 3", 5.00, 1);

        $expected = 20.00 + 45.00 + 5.00; // = 70.00
        $actual = $invoice->getTotal();

        $this->assert(
            $actual === $expected,
            "test_add_multiple_items",
            "Total should be $70.00, got $" . number_format($actual, 2)
        );
    }

    /**
     * Test: Save invoice to file and load it back
     * Status: FAILING ✗
     *
     * Fails because saveToFile() overwrites the entire file
     * When loading, it can't find the invoice because structure is wrong
     */
    private function test_save_and_load()
    {
        $testFile = __DIR__ . '/../data/test_invoices.json';

        // Clean up first
        if (file_exists($testFile)) {
            unlink($testFile);
        }

        // Create and save first invoice
        $invoice1 = new Invoice("Customer 1");
        $invoice1->addItem("Item A", 100.00, 1);
        $invoice1->saveToFile($testFile);

        // Create and save second invoice
        $invoice2 = new Invoice("Customer 2");
        $invoice2->addItem("Item B", 200.00, 1);
        $invoice2->saveToFile($testFile);

        // Try to load first invoice - this will fail
        // because saveToFile overwrites everything
        try {
            $loaded = Invoice::loadFromFile($invoice1->getId(), $testFile);
            $this->assert(
                $loaded->getCustomer() === "Customer 1",
                "test_save_and_load",
                "Should be able to load first invoice"
            );
        } catch (Exception $e) {
            $this->assert(
                false,
                "test_save_and_load",
                "Failed to load invoice: " . $e->getMessage()
            );
        }

        // Clean up
        if (file_exists($testFile)) {
            unlink($testFile);
        }
    }

    /**
     * Test: Tax calculation
     * Status: PASSING ✓
     *
     * This works because the hardcoded tax rate is consistent
     * (Even though it should load from JSON instead)
     */
    // private function test_tax_calculation()
    // {
    //     $subtotal = 100.00;

    //     $regions = [
    //         'US-CA' => 0.0725,
    //         'US-NY' => 0.08,
    //         'CA-ON' => 0.13,
    //         'EU-DE' => 0.19
    //     ];

    //     foreach ($regions as $region => $rate) {
    //         $expected = $subtotal * $rate;
    //         $tax = InvoiceCalculator::calculateTax($subtotal, $region);

    //         $this->assertFloatEquals(
    //             $tax,
    //             $expected,
    //             "test_tax_calculation - $region",
    //             "Tax should match JSON rate"
    //         );
    //     }
    // }
    private function assertFloatEquals($actual, $expected, $testName, $message, $eps = 0.00001)
    {
        $this->assert(
            abs((float) $actual - (float) $expected) < $eps,
            $testName,
            $message . " (expected " . number_format($expected, 2) . ", got " . number_format($actual, 2) . ")"
        );
    }

    /**
     * Simple assertion helper
     */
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
}

// Don't auto-run if included by run_tests.php
if (basename(__FILE__) === basename($_SERVER['PHP_SELF'])) {
    $test = new InvoiceTest();
    $success = $test->runAll();
    exit($success ? 0 : 1);
}
