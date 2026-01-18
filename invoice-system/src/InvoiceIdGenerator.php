<?php

class InvoiceIdGenerator
{
    private static $lastMs = 0;
    private static $seq = 0;

    private const EPOCH_MS = 1735689600000;

    public static function nextId(int $nodeId): string
    {
        if ($nodeId < 0 || $nodeId > 1023) {
            throw new Exception("nodeId must be between 0 and 1023");
        }

        $ms = (int) floor(microtime(true) * 1000);

        if ($ms === self::$lastMs) {
            self::$seq = (self::$seq + 1) & 0xFFF; 
            if (self::$seq === 0) {
                do {
                    $ms = (int) floor(microtime(true) * 1000);
                } while ($ms === self::$lastMs);
            }
        } else {
            self::$seq = 0;
        }

        self::$lastMs = $ms;

        $timePart = ($ms - self::EPOCH_MS) & 0x1FFFFFFFFFF;
        $id = ($timePart << 22) | (($nodeId & 0x3FF) << 12) | (self::$seq & 0xFFF);

        $base36 = strtoupper(base_convert((string) $id, 10, 36));

        return 'INV-' . $base36;
    }
}
