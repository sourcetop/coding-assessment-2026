<?php
require_once __DIR__ . '/InvoiceIdGenerator.php';

require_once __DIR__ . '/InvoiceValidator.php';

class Invoice
{
    private $customer;
    private $items = [];
    private $discount = 0.0;
    private $id;
    private $createdAt;

    public function __construct(string $customerName)
    {
        $this->customer = InvoiceValidator::customerName($customerName);

        $nodeId = (int) (getenv('INVOICE_NODE_ID') ?: 1);
        $this->id = InvoiceIdGenerator::nextId($nodeId);

        $this->createdAt = date('Y-m-d H:i:s');
    }

    public function addItem($name, $price, $qty, $isSale = false)
    {
        $item = InvoiceValidator::validateItem($name, $price, $qty);
        $item['sale'] = (bool) $isSale;
        $this->items[] = $item;
    }

    public function getSubtotal()
    {
        $subtotal = 0.0;
        foreach ($this->items as $item) {
            $subtotal += InvoiceCalculator::calculateLineItem($item);
        }
        return $subtotal;
    }

    public function getDiscount()
    {
        return (float) $this->discount;
    }

    public function setDiscountAmount($amount)
    {
        $this->discount = max(0.0, (float) $amount);
    }

    public function applyDiscount($percent)
    {
        if (!is_numeric($percent) || (float) $percent < 0 || (float) $percent > 100) {
            throw new Exception("Invalid discount percentage");
        }

        $subtotal = $this->getSubtotal();
        $this->discount = $subtotal * ((float) $percent / 100.0);
    }

    public function getTotal()
    {
        return $this->getSubtotal() - $this->discount;
    }

    public function getId()
    {
        return $this->id;
    }

    public function getCustomer()
    {
        return $this->customer;
    }

    public function getItems()
    {
        return $this->items;
    }

    public function toArray()
    {
        return [
            'id' => $this->id,
            'customer' => $this->customer,
            'items' => $this->items,
            'subtotal' => $this->getSubtotal(),
            'discount' => $this->discount,
            'total' => $this->getTotal(),
            'created_at' => $this->createdAt,
        ];
    }

    public function saveToFile($filename = 'data/invoices.json')
    {
        $data = $this->toArray();

        $invoices = [];
        if (file_exists($filename)) {
            $contents = file_get_contents($filename);
            $decoded = json_decode($contents, true);
            if (is_array($decoded)) {
                $invoices = $decoded;
            }
        }

        if (isset($invoices['id'])) {
            $invoices = [$invoices];
        }

        $invoices[] = $data;

        file_put_contents($filename, json_encode($invoices, JSON_PRETTY_PRINT));
        return true;
    }


    public static function loadFromFile($id, $filename = 'data/invoices.json')
    {
        if (!file_exists($filename)) {
            throw new Exception("Invoice file not found");
        }

        $contents = file_get_contents($filename);
        $invoices = json_decode($contents, true);

        if (!is_array($invoices)) {
            throw new Exception("Invoice file contains invalid JSON");
        }

        if (isset($invoices['id'])) {
            $invoices = [$invoices];
        }

        foreach ($invoices as $invoiceData) {
            if (($invoiceData['id'] ?? null) == $id) {

                $invoice = new Invoice($invoiceData['customer']); // customer required
                $invoice->id = $invoiceData['id'];
                $invoice->discount = (float) ($invoiceData['discount'] ?? 0);

                foreach (($invoiceData['items'] ?? []) as $item) {
                    $qty = isset($item['quantity']) ? $item['quantity'] : $item['qty'];

                    $invoice->addItem(
                        $item['name'],
                        $item['price'],
                        $qty,
                        (bool) ($item['sale'] ?? false)
                    );
                }

                return $invoice;
            }
        }

        throw new Exception("Invoice not found: " . $id);
    }
}
