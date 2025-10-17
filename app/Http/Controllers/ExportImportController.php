<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\Customer;
use App\Models\PurchaseOrder;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;
use League\Csv\Writer;
use League\Csv\Reader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Barryvdh\DomPDF\Facade\Pdf;

class ExportImportController extends Controller
{
    public function index()
    {
        return view('export-import.index');
    }

    // Export Products
    public function exportProducts(Request $request)
    {
        $format = $request->get('format', 'csv');
        $products = Product::with(['category', 'locations'])->get();

        switch ($format) {
            case 'csv':
                return $this->exportProductsCSV($products);
            case 'excel':
                return $this->exportProductsExcel($products);
            case 'pdf':
                return $this->exportProductsPDF($products);
            default:
                return redirect()->back()->with('error', 'Invalid export format');
        }
    }

    private function exportProductsCSV($products)
    {
        $csv = Writer::createFromString('');
        
        // Headers
        $csv->insertOne([
            'ID', 'Name', 'SKU', 'Barcode', 'Category', 'Price', 'Cost', 'Stock Quantity',
            'Min Stock Level', 'Track Stock', 'Status', 'Description', 'Created At'
        ]);

        // Data
        foreach ($products as $product) {
            $csv->insertOne([
                $product->id,
                $product->name,
                $product->sku,
                $product->barcode,
                $product->category->name ?? '',
                $product->price,
                $product->cost,
                $product->stock_quantity,
                $product->min_stock_level,
                $product->track_stock ? 'Yes' : 'No',
                $product->is_active ? 'Active' : 'Inactive',
                $product->description,
                $product->created_at->format('Y-m-d H:i:s')
            ]);
        }

        $filename = 'products_' . date('Y-m-d_H-i-s') . '.csv';
        
        return Response::make($csv->toString(), 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    private function exportProductsExcel($products)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Headers
        $headers = [
            'ID', 'Name', 'SKU', 'Barcode', 'Category', 'Price', 'Cost', 'Stock Quantity',
            'Min Stock Level', 'Track Stock', 'Status', 'Description', 'Created At'
        ];
        
        $sheet->fromArray($headers, null, 'A1');

        // Data
        $row = 2;
        foreach ($products as $product) {
            $sheet->fromArray([
                $product->id,
                $product->name,
                $product->sku,
                $product->barcode,
                $product->category->name ?? '',
                $product->price,
                $product->cost,
                $product->stock_quantity,
                $product->min_stock_level,
                $product->track_stock ? 'Yes' : 'No',
                $product->is_active ? 'Active' : 'Inactive',
                $product->description,
                $product->created_at->format('Y-m-d H:i:s')
            ], null, 'A' . $row);
            $row++;
        }

        $filename = 'products_' . date('Y-m-d_H-i-s') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        
        $temp = tempnam(sys_get_temp_dir(), $filename);
        $writer->save($temp);
        
        return response()->download($temp, $filename)->deleteFileAfterSend(true);
    }

    private function exportProductsPDF($products)
    {
        $pdf = Pdf::loadView('exports.products-pdf', compact('products'));
        $filename = 'products_' . date('Y-m-d_H-i-s') . '.pdf';
        
        return $pdf->download($filename);
    }

    // Export Sales
    public function exportSales(Request $request)
    {
        $format = $request->get('format', 'csv');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        $query = Sale::with(['customer', 'user', 'items.product']);
        
        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $sales = $query->get();

        switch ($format) {
            case 'csv':
                return $this->exportSalesCSV($sales);
            case 'excel':
                return $this->exportSalesExcel($sales);
            case 'pdf':
                return $this->exportSalesPDF($sales);
            default:
                return redirect()->back()->with('error', 'Invalid export format');
        }
    }

    private function exportSalesCSV($sales)
    {
        $csv = Writer::createFromString('');
        
        // Headers
        $csv->insertOne([
            'Sale Number', 'Customer', 'Total Amount', 'Tax Amount', 'Payment Method',
            'Status', 'Cashier', 'Date', 'Items Count'
        ]);

        // Data
        foreach ($sales as $sale) {
            $csv->insertOne([
                $sale->sale_number,
                $sale->customer->name ?? 'Walk-in Customer',
                $sale->total_amount,
                $sale->tax_amount,
                $sale->payment_method,
                $sale->status,
                $sale->user->name ?? '',
                $sale->created_at->format('Y-m-d H:i:s'),
                $sale->items->count()
            ]);
        }

        $filename = 'sales_' . date('Y-m-d_H-i-s') . '.csv';
        
        return Response::make($csv->toString(), 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    private function exportSalesExcel($sales)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Headers
        $headers = [
            'Sale Number', 'Customer', 'Total Amount', 'Tax Amount', 'Payment Method',
            'Status', 'Cashier', 'Date', 'Items Count'
        ];
        
        $sheet->fromArray($headers, null, 'A1');

        // Data
        $row = 2;
        foreach ($sales as $sale) {
            $sheet->fromArray([
                $sale->sale_number,
                $sale->customer->name ?? 'Walk-in Customer',
                $sale->total_amount,
                $sale->tax_amount,
                $sale->payment_method,
                $sale->status,
                $sale->user->name ?? '',
                $sale->created_at->format('Y-m-d H:i:s'),
                $sale->items->count()
            ], null, 'A' . $row);
            $row++;
        }

        $filename = 'sales_' . date('Y-m-d_H-i-s') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        
        $temp = tempnam(sys_get_temp_dir(), $filename);
        $writer->save($temp);
        
        return response()->download($temp, $filename)->deleteFileAfterSend(true);
    }

    private function exportSalesPDF($sales)
    {
        $pdf = Pdf::loadView('exports.sales-pdf', compact('sales'));
        $filename = 'sales_' . date('Y-m-d_H-i-s') . '.pdf';
        
        return $pdf->download($filename);
    }

    // Import Products
    public function importProducts(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,xlsx,xls',
        ]);

        $file = $request->file('file');
        $extension = $file->getClientOriginalExtension();

        try {
            if ($extension === 'csv') {
                return $this->importProductsCSV($file);
            } else {
                return $this->importProductsExcel($file);
            }
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    private function importProductsCSV($file)
    {
        $csv = Reader::createFromPath($file->getPathname(), 'r');
        $csv->setHeaderOffset(0);
        
        $records = $csv->getRecords();
        $imported = 0;
        $errors = [];

        foreach ($records as $offset => $record) {
            try {
                $category = null;
                if (!empty($record['Category'])) {
                    $category = Category::firstOrCreate(['name' => $record['Category']]);
                }

                Product::create([
                    'name' => $record['Name'],
                    'sku' => $record['SKU'],
                    'barcode' => $record['Barcode'] ?? null,
                    'category_id' => $category?->id,
                    'price' => $record['Price'],
                    'cost' => $record['Cost'] ?? 0,
                    'stock_quantity' => $record['Stock Quantity'] ?? 0,
                    'min_stock_level' => $record['Min Stock Level'] ?? 0,
                    'track_stock' => in_array(strtolower($record['Track Stock'] ?? ''), ['yes', '1', 'true']),
                    'is_active' => in_array(strtolower($record['Status'] ?? ''), ['active', '1', 'true']),
                    'description' => $record['Description'] ?? null,
                ]);

                $imported++;
            } catch (\Exception $e) {
                $errors[] = "Row " . ($offset + 2) . ": " . $e->getMessage();
            }
        }

        $message = "Imported {$imported} products successfully.";
        if (!empty($errors)) {
            $message .= " Errors: " . implode(', ', array_slice($errors, 0, 5));
        }

        return redirect()->back()->with('success', $message);
    }

    private function importProductsExcel($file)
    {
        $spreadsheet = IOFactory::load($file->getPathname());
        $worksheet = $spreadsheet->getActiveSheet();
        $rows = $worksheet->toArray();
        
        $headers = array_shift($rows); // Remove header row
        $imported = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            try {
                if (empty($row[1])) continue; // Skip empty rows

                $category = null;
                if (!empty($row[4])) {
                    $category = Category::firstOrCreate(['name' => $row[4]]);
                }

                Product::create([
                    'name' => $row[1],
                    'sku' => $row[2],
                    'barcode' => $row[3] ?? null,
                    'category_id' => $category?->id,
                    'price' => $row[5] ?? 0,
                    'cost' => $row[6] ?? 0,
                    'stock_quantity' => $row[7] ?? 0,
                    'min_stock_level' => $row[8] ?? 0,
                    'track_stock' => in_array(strtolower($row[9] ?? ''), ['yes', '1', 'true']),
                    'is_active' => in_array(strtolower($row[10] ?? ''), ['active', '1', 'true']),
                    'description' => $row[11] ?? null,
                ]);

                $imported++;
            } catch (\Exception $e) {
                $errors[] = "Row " . ($index + 2) . ": " . $e->getMessage();
            }
        }

        $message = "Imported {$imported} products successfully.";
        if (!empty($errors)) {
            $message .= " Errors: " . implode(', ', array_slice($errors, 0, 5));
        }

        return redirect()->back()->with('success', $message);
    }

    // Export Customers
    public function exportCustomers(Request $request)
    {
        $format = $request->get('format', 'csv');
        $customers = Customer::all();

        switch ($format) {
            case 'csv':
                return $this->exportCustomersCSV($customers);
            case 'excel':
                return $this->exportCustomersExcel($customers);
            default:
                return redirect()->back()->with('error', 'Invalid export format');
        }
    }

    private function exportCustomersCSV($customers)
    {
        $csv = Writer::createFromString('');
        
        // Headers
        $csv->insertOne([
            'ID', 'Name', 'Email', 'Phone', 'Address', 'City', 'State', 'Postal Code', 'Created At'
        ]);

        // Data
        foreach ($customers as $customer) {
            $csv->insertOne([
                $customer->id,
                $customer->name,
                $customer->email,
                $customer->phone,
                $customer->address,
                $customer->city,
                $customer->state,
                $customer->postal_code,
                $customer->created_at->format('Y-m-d H:i:s')
            ]);
        }

        $filename = 'customers_' . date('Y-m-d_H-i-s') . '.csv';
        
        return Response::make($csv->toString(), 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    private function exportCustomersExcel($customers)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Headers
        $headers = [
            'ID', 'Name', 'Email', 'Phone', 'Address', 'City', 'State', 'Postal Code', 'Created At'
        ];
        
        $sheet->fromArray($headers, null, 'A1');

        // Data
        $row = 2;
        foreach ($customers as $customer) {
            $sheet->fromArray([
                $customer->id,
                $customer->name,
                $customer->email,
                $customer->phone,
                $customer->address,
                $customer->city,
                $customer->state,
                $customer->postal_code,
                $customer->created_at->format('Y-m-d H:i:s')
            ], null, 'A' . $row);
            $row++;
        }

        $filename = 'customers_' . date('Y-m-d_H-i-s') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        
        $temp = tempnam(sys_get_temp_dir(), $filename);
        $writer->save($temp);
        
        return response()->download($temp, $filename)->deleteFileAfterSend(true);
    }
}