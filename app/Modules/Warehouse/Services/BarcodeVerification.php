<?php
namespace App\Modules\Warehouse\Services;

use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class BarcodeVerification
{
    public function verify(Collection $items, array $codes, ?array $quantities = null): void
    {
        foreach ($items as $item) {
            if ($quantities !== null && (float) ($quantities[$item->id] ?? 0) <= 0) continue;
            $expected = $item->product->barcode;
            $scanned = trim((string) ($codes[$item->id] ?? ''));
            if (!$expected || $scanned === '' || !hash_equals((string) $expected, $scanned)) {
                throw ValidationException::withMessages(['scan_codes' => "El código escaneado no coincide con {$item->product->name}, o el producto no tiene código. Podés usar carga manual."]);
            }
        }
    }
}
