<?php

namespace App\Jobs;

use App\Models\User;
use App\Notifications\ImportCompletedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ProcessBulkImportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 600; // 10 minutes
    public $tries = 2;

    public function __construct(
        public string $filePath,
        public string $importType,
        public User $user,
        public array $options = []
    ) {}

    public function handle(): void
    {
        $results = [
            'total' => 0,
            'successful' => 0,
            'failed' => 0,
            'errors' => []
        ];

        try {
            $data = $this->parseFile();
            $results['total'] = count($data);

            DB::beginTransaction();

            foreach ($data as $index => $row) {
                try {
                    $this->processRow($row, $index + 1);
                    $results['successful']++;
                } catch (\Exception $e) {
                    $results['failed']++;
                    $results['errors'][] = [
                        'row' => $index + 1,
                        'error' => $e->getMessage(),
                        'data' => $row
                    ];
                }
            }

            DB::commit();

            // Clean up uploaded file
            Storage::delete($this->filePath);

            // Notify user of completion
            $this->user->notify(new ImportCompletedNotification($this->importType, $results));

        } catch (\Exception $e) {
            DB::rollBack();
            
            \Log::error('Bulk import failed', [
                'import_type' => $this->importType,
                'user_id' => $this->user->id,
                'file_path' => $this->filePath,
                'error' => $e->getMessage()
            ]);

            throw $e;
        }
    }

    protected function parseFile(): array
    {
        $content = Storage::get($this->filePath);
        $extension = pathinfo($this->filePath, PATHINFO_EXTENSION);

        return match (strtolower($extension)) {
            'csv' => $this->parseCsv($content),
            'json' => json_decode($content, true),
            'xlsx', 'xls' => $this->parseExcel($content),
            default => throw new \InvalidArgumentException('Unsupported file format: ' . $extension)
        };
    }

    protected function parseCsv(string $content): array
    {
        $lines = explode("\n", trim($content));
        $headers = str_getcsv(array_shift($lines));
        $data = [];

        foreach ($lines as $line) {
            if (trim($line)) {
                $values = str_getcsv($line);
                $data[] = array_combine($headers, $values);
            }
        }

        return $data;
    }

    protected function parseExcel(string $content): array
    {
        // Excel parsing would require a library like PhpSpreadsheet
        throw new \Exception('Excel import not implemented yet');
    }

    protected function processRow(array $row, int $rowNumber): void
    {
        match ($this->importType) {
            'products' => $this->importProduct($row, $rowNumber),
            'customers' => $this->importCustomer($row, $rowNumber),
            'suppliers' => $this->importSupplier($row, $rowNumber),
            'categories' => $this->importCategory($row, $rowNumber),
            default => throw new \InvalidArgumentException('Invalid import type: ' . $this->importType)
        };
    }

    protected function importProduct(array $row, int $rowNumber): void
    {
        $validator = Validator::make($row, [
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:100|unique:products,sku',
            'price' => 'required|numeric|min:0',
            'category' => 'required|string'
        ]);

        if ($validator->fails()) {
            throw new \Exception('Validation failed: ' . implode(', ', $validator->errors()->all()));
        }

        // Create product logic here
        \Log::info('Would create product', $row);
    }

    protected function importCustomer(array $row, int $rowNumber): void
    {
        $validator = Validator::make($row, [
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:customers,email',
            'phone' => 'nullable|string|max:20'
        ]);

        if ($validator->fails()) {
            throw new \Exception('Validation failed: ' . implode(', ', $validator->errors()->all()));
        }

        // Create customer logic here
        \Log::info('Would create customer', $row);
    }

    protected function importSupplier(array $row, int $rowNumber): void
    {
        // Supplier import logic
        \Log::info('Would create supplier', $row);
    }

    protected function importCategory(array $row, int $rowNumber): void
    {
        // Category import logic
        \Log::info('Would create category', $row);
    }

    public function failed(\Throwable $exception): void
    {
        // Clean up file on failure
        Storage::delete($this->filePath);

        \Log::error('Bulk import job failed', [
            'import_type' => $this->importType,
            'user_id' => $this->user->id,
            'file_path' => $this->filePath,
            'exception' => $exception->getMessage()
        ]);
    }
}