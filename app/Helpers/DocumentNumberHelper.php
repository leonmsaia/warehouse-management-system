<?php

namespace App\Helpers;

use Illuminate\Support\Facades\DB;

class DocumentNumberHelper
{
    /**
     * Generate next document number for a sequence
     */
    public static function generate(string $sequenceName, string $prefix): string
    {
        return DB::transaction(function () use ($sequenceName, $prefix) {
            DB::table('sequences')->insertOrIgnore(['type'=>$sequenceName, 'prefix'=>$prefix, 'next_number'=>1]);
            $sequence = DB::table('sequences')->where('type', $sequenceName)->where('prefix', $prefix)->lockForUpdate()->first();
            $maxNumber = self::getMaxNumberForPrefix($sequenceName, $prefix);
            $nextValue = max($sequence->next_number, $maxNumber + 1);
            DB::table('sequences')->where('id',$sequence->id)->update(['next_number'=>$nextValue + 1]);

            return $prefix . str_pad($nextValue, 6, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Get the maximum number used for a prefix by checking existing documents
     */
    private static function getMaxNumberForPrefix(string $sequenceName, string $prefix): int
    {
        $maxNumber = 0;
        
        switch ($sequenceName) {
            case 'purchase_order':
                $lastPO = DB::table('purchase_orders')
                    ->where('po_number', 'like', $prefix . '%')
                    ->orderBy('po_number', 'desc')
                    ->first();
                if ($lastPO) {
                    $number = (int) str_replace($prefix, '', $lastPO->po_number);
                    $maxNumber = max($maxNumber, $number);
                }
                break;
            case 'sales_order':
                $lastSO = DB::table('sales_orders')
                    ->where('order_number', 'like', $prefix . '%')
                    ->orderBy('order_number', 'desc')
                    ->first();
                if ($lastSO) {
                    $number = (int) str_replace($prefix, '', $lastSO->order_number);
                    $maxNumber = max($maxNumber, $number);
                }
                break;
            case 'receipt':
                $lastRec = DB::table('receipts')
                    ->where('receipt_number', 'like', $prefix . '%')
                    ->orderBy('receipt_number', 'desc')
                    ->first();
                if ($lastRec) {
                    $number = (int) str_replace($prefix, '', $lastRec->receipt_number);
                    $maxNumber = max($maxNumber, $number);
                }
                break;
        }
        
        return $maxNumber;
    }


    /**
     * Generate sales order number
     */
    public static function generateSalesOrderNumber(): string
    {
        return self::generate('sales_order', 'SO-');
    }

    /**
     * Generate shipment number
     */
    public static function generateShipmentNumber(): string
    {
        return self::generate('shipment', 'SHIP-');
    }


    /**
     * Generate purchase order number
     */
    public static function generatePurchaseOrderNumber(): string
    {
        return self::generate('purchase_order', 'PO-');
    }

    /**
     * Generate receipt number
     */
    public static function generateReceiptNumber(): string
    {
        return self::generate('receipt', 'REC-');
    }

}

