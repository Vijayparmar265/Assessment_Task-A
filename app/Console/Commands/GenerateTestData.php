<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class GenerateTestData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:generate-data 
                            {--rows=10000 : Number of product rows to generate}
                            {--invalid=100 : Number of invalid rows to include}
                            {--duplicates=50 : Number of duplicate SKUs to include}';
                            
    protected $description = 'Generate test CSV data for bulk import testing';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $totalRows = (int) $this->option('rows');
        $invalidRows = (int) $this->option('invalid');
        $duplicates = (int) $this->option('duplicates');

        $this->info("Generating test CSV with {$totalRows} rows...");
        $this->info("- Invalid rows: {$invalidRows}");
        $this->info("- Duplicate SKUs: {$duplicates}");

        $filename = 'test_products_' . date('Ymd_His') . '.csv';
        $filepath = storage_path('app/test_data/' . $filename);

        // Ensure directory exists
        if (!file_exists(dirname($filepath))) {
            mkdir(dirname($filepath), 0755, true);
        }

        $handle = fopen($filepath, 'w');

        // Write header
        fputcsv($handle, ['sku', 'name', 'description', 'price', 'stock_quantity', 'image_uuid']);

        $skus = [];
        $validRowsGenerated = 0;
        $invalidRowsGenerated = 0;
        $duplicateRowsGenerated = 0;

        $progressBar = $this->output->createProgressBar($totalRows);
        $progressBar->start();

        for ($i = 0; $i < $totalRows; $i++) {
            $row = $this->generateRow($i, $skus, $invalidRows, $invalidRowsGenerated, $duplicates, $duplicateRowsGenerated);
            
            fputcsv($handle, $row);

            if ($row['valid'] ?? true) {
                $validRowsGenerated++;
            } else {
                $invalidRowsGenerated++;
            }

            $progressBar->advance();
        }

        fclose($handle);
        $progressBar->finish();
        $this->newLine(2);

        $fileSize = filesize($filepath);
        $fileSizeMB = round($fileSize / 1024 / 1024, 2);

        $this->info("✅ Test data generated successfully!");
        $this->table(
            ['Metric', 'Value'],
            [
                ['Total Rows', number_format($totalRows)],
                ['Valid Rows', number_format($validRowsGenerated)],
                ['Invalid Rows', number_format($invalidRowsGenerated)],
                ['Duplicate SKUs', number_format($duplicateRowsGenerated)],
                ['File Size', "{$fileSizeMB} MB"],
                ['File Path', $filepath],
            ]
        );

        $this->newLine();
        $this->comment("You can now import this file using:");
        $this->line("  POST /api/products/import");
        $this->line("  File: {$filename}");

        return Command::SUCCESS;
    }

    /**
     * Generate a single row
     */
    private function generateRow(int $index, array &$skus, int $maxInvalid, int &$invalidCount, int $maxDuplicates, int &$duplicateCount): array
    {
        $faker = \Faker\Factory::create();

        $shouldBeInvalid = $invalidCount < $maxInvalid && rand(1, 100) <= 5; // 5% chance

        $shouldBeDuplicate = !empty($skus) && $duplicateCount < $maxDuplicates && rand(1, 100) <= 3; // 3% chance

        if ($shouldBeInvalid) {
            $invalidCount++;
            return $this->generateInvalidRow($faker);
        }

        // Generate SKU
        if ($shouldBeDuplicate) {
            $sku = $skus[array_rand($skus)];
            $duplicateCount++;
        } else {
            $sku = 'SKU-' . str_pad($index, 8, '0', STR_PAD_LEFT);
            $skus[] = $sku;
        }

        $categories = ['Electronics', 'Clothing', 'Books', 'Home & Garden', 'Sports', 'Toys', 'Food & Beverage'];
        $category = $faker->randomElement($categories);

        return [
            'sku' => $sku,
            'name' => $faker->words(rand(2, 5), true) . ' - ' . $category,
            'description' => $faker->optional(0.7)->sentence(rand(10, 20)),
            'price' => $faker->randomFloat(2, 0.99, 999.99),
            'stock_quantity' => $faker->numberBetween(0, 1000),
            'image_uuid' => '', 
        ];
    }

    /**
     * Generate an invalid row (missing required fields)
     */
    private function generateInvalidRow($faker): array
    {
        $invalidTypes = [
            'missing_sku' => ['sku' => '', 'name' => $faker->word, 'price' => 10.00, 'stock_quantity' => 5],
            'missing_name' => ['sku' => 'INVALID-' . uniqid(), 'name' => '', 'price' => 10.00, 'stock_quantity' => 5],
            'missing_price' => ['sku' => 'INVALID-' . uniqid(), 'name' => $faker->word, 'price' => '', 'stock_quantity' => 5],
            'invalid_price' => ['sku' => 'INVALID-' . uniqid(), 'name' => $faker->word, 'price' => 'not-a-number', 'stock_quantity' => 5],
            'invalid_stock' => ['sku' => 'INVALID-' . uniqid(), 'name' => $faker->word, 'price' => 10.00, 'stock_quantity' => 'invalid'],
            'negative_price' => ['sku' => 'INVALID-' . uniqid(), 'name' => $faker->word, 'price' => -10.00, 'stock_quantity' => 5],
        ];

        $row = $faker->randomElement($invalidTypes);
        $row['description'] = '';
        $row['image_uuid'] = '';
        $row['valid'] = false;

        return $row;
    }

    /**
     * Generate test images
     */
    public function generateTestImages(int $count = 100)
    {
        $this->info("Generating {$count} test images...");

        $directory = storage_path('app/test_data/images');
        if (!file_exists($directory)) {
            mkdir($directory, 0755, true);
        }

        $progressBar = $this->output->createProgressBar($count);
        $progressBar->start();

        for ($i = 0; $i < $count; $i++) {
            $width = rand(800, 2000);
            $height = rand(600, 1500);
            
            // Create a simple colored rectangle image
            $image = imagecreatetruecolor($width, $height);
            $bgColor = imagecolorallocate($image, rand(0, 255), rand(0, 255), rand(0, 255));
            imagefill($image, 0, 0, $bgColor);

            // Add some text
            $textColor = imagecolorallocate($image, 255, 255, 255);
            imagestring($image, 5, 10, 10, "Test Image #" . ($i + 1), $textColor);

            $filename = "test_image_" . str_pad($i + 1, 4, '0', STR_PAD_LEFT) . ".jpg";
            imagejpeg($image, $directory . '/' . $filename, 85);
            imagedestroy($image);

            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine(2);
        $this->info("✅ Test images generated in: {$directory}");
    }
}
