<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class BarcodeController extends Controller
{
    public function generate(Product $product)
    {
        $barcode = $product->generateBarcode();
        
        return response()->json([
            'success' => true,
            'barcode' => $barcode,
            'message' => 'Barcode generated successfully'
        ]);
    }

    public function search(Request $request)
    {
        $request->validate([
            'barcode' => 'required|string'
        ]);

        $product = Product::where('barcode', $request->barcode)
            ->with(['category', 'supplier'])
            ->first();

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'price' => $product->price,
                'cost' => $product->cost,
                'stock_quantity' => $product->stock_quantity,
                'category' => $product->category->name ?? null,
                'supplier' => $product->supplier->name ?? null,
                'is_active' => $product->is_active,
                'track_stock' => $product->track_stock
            ]
        ]);
    }

    public function printLabel(Product $product)
    {
        // Generate barcode SVG using a simple barcode library
        $barcodeSvg = $this->generateBarcodeSvg($product->barcode, $product->barcode_type);
        
        return view('barcodes.print-label', compact('product', 'barcodeSvg'));
    }

    public function bulkPrint(Request $request)
    {
        $request->validate([
            'product_ids' => 'required|array',
            'product_ids.*' => 'exists:products,id',
            'copies' => 'integer|min:1|max:100'
        ]);

        $products = Product::whereIn('id', $request->product_ids)->get();
        $copies = $request->copies ?? 1;
        
        $labels = [];
        foreach ($products as $product) {
            for ($i = 0; $i < $copies; $i++) {
                $labels[] = [
                    'product' => $product,
                    'barcodeSvg' => $this->generateBarcodeSvg($product->barcode, $product->barcode_type)
                ];
            }
        }

        return view('barcodes.bulk-print', compact('labels'));
    }

    private function generateBarcodeSvg($barcode, $type = 'CODE128')
    {
        // Simple barcode SVG generation for CODE128
        // In a real implementation, you'd use a proper barcode library like picqer/php-barcode-generator
        
        $width = 2;
        $height = 50;
        $x = 0;
        $svg = '<svg width="' . (strlen($barcode) * $width * 8) . '" height="' . ($height + 20) . '" xmlns="http://www.w3.org/2000/svg">';
        
        // Simple pattern generation (this is a simplified version)
        for ($i = 0; $i < strlen($barcode); $i++) {
            $char = ord($barcode[$i]);
            for ($j = 0; $j < 8; $j++) {
                if ($char & (1 << $j)) {
                    $svg .= '<rect x="' . $x . '" y="0" width="' . $width . '" height="' . $height . '" fill="black"/>';
                }
                $x += $width;
            }
        }
        
        // Add text
        $svg .= '<text x="' . (strlen($barcode) * $width * 4) . '" y="' . ($height + 15) . '" text-anchor="middle" font-family="Arial" font-size="12">' . $barcode . '</text>';
        $svg .= '</svg>';
        
        return $svg;
    }

    public function scanner()
    {
        return view('barcodes.scanner');
    }

    public function validateBarcode(Request $request)
    {
        $request->validate([
            'barcode' => 'required|string',
            'type' => 'required|in:CODE128,EAN13,UPC,CODE39'
        ]);

        $isValid = $this->isValidBarcode($request->barcode, $request->type);
        
        return response()->json([
            'valid' => $isValid,
            'message' => $isValid ? 'Valid barcode' : 'Invalid barcode format'
        ]);
    }

    private function isValidBarcode($barcode, $type)
    {
        switch ($type) {
            case 'EAN13':
                return $this->isValidEAN13($barcode);
            case 'UPC':
                return $this->isValidUPC($barcode);
            case 'CODE39':
                return $this->isValidCODE39($barcode);
            case 'CODE128':
            default:
                return $this->isValidCODE128($barcode);
        }
    }

    private function isValidEAN13($barcode)
    {
        if (strlen($barcode) !== 13 || !ctype_digit($barcode)) {
            return false;
        }
        
        $checkDigit = substr($barcode, -1);
        $code = substr($barcode, 0, 12);
        
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += $code[$i] * (($i % 2 == 0) ? 1 : 3);
        }
        
        $calculatedCheckDigit = (10 - ($sum % 10)) % 10;
        
        return $checkDigit == $calculatedCheckDigit;
    }

    private function isValidUPC($barcode)
    {
        if (strlen($barcode) !== 12 || !ctype_digit($barcode)) {
            return false;
        }
        
        $checkDigit = substr($barcode, -1);
        $code = substr($barcode, 0, 11);
        
        $sum = 0;
        for ($i = 0; $i < 11; $i++) {
            $sum += $code[$i] * (($i % 2 == 0) ? 3 : 1);
        }
        
        $calculatedCheckDigit = (10 - ($sum % 10)) % 10;
        
        return $checkDigit == $calculatedCheckDigit;
    }

    private function isValidCODE39($barcode)
    {
        // CODE39 allows alphanumeric characters and some special characters
        return preg_match('/^[A-Z0-9\-\.\$\/\+\%\*\s]+$/', $barcode);
    }

    private function isValidCODE128($barcode)
    {
        // CODE128 can encode all ASCII characters
        return strlen($barcode) > 0 && strlen($barcode) <= 80;
    }
}