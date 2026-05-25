<?php

namespace App\Services;

use App\ProductVariation;
use App\VariationLocationDetails;
use App\Utils\ProductUtil;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InventorySyncService
{
    protected $productUtil;

    public function __construct(ProductUtil $productUtil)
    {
        $this->productUtil = $productUtil;
    }

    /**
     * Deduct stock for synced offline invoice items.
     *
     * @param array $products
     * @param int $location_id
     * @return array ['success' => bool, 'conflicts' => array]
     */
    public function syncAndDeductInventory(array $products, $location_id)
    {
        $conflicts = [];
        $success = true;

        DB::beginTransaction();

        try {
            foreach ($products as $product) {
                $product_id = $product['product_id'];
                $variation_id = $product['variation_id'];
                $quantity = $this->productUtil->num_uf($product['quantity']);

                if (isset($product['base_unit_multiplier']) && !empty($product['base_unit_multiplier'])) {
                    $quantity = $quantity * $product['base_unit_multiplier'];
                }

                // Check current stock
                $location_details = VariationLocationDetails::where('variation_id', $variation_id)
                    ->where('product_id', $product_id)
                    ->where('location_id', $location_id)
                    ->lockForUpdate()
                    ->first();

                if ($location_details) {
                    if ($location_details->qty_available < $quantity) {
                        $conflicts[] = [
                            'product_id' => $product_id,
                            'variation_id' => $variation_id,
                            'requested_qty' => $quantity,
                            'available_qty' => $location_details->qty_available
                        ];
                    }

                    // Decrease stock regardless to match offline action, or allow negative stock based on settings
                    $this->productUtil->decreaseProductQuantity(
                        $product_id,
                        $variation_id,
                        $location_id,
                        $quantity
                    );
                }
            }

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('InventorySyncService Error: ' . $e->getMessage());
            $success = false;
        }

        return [
            'success' => $success,
            'conflicts' => $conflicts
        ];
    }
}
