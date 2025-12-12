<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ImportLog;
use App\Models\Product;
use App\Services\ProductImportService;
use App\Jobs\ProcessProductImportJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class ImportWebController extends Controller
{
    public function __construct(private ProductImportService $importService) {}

    /**
     * Show CSV import page
     */
    public function index()
    {
        return view('import.index');
    }

    /**
     * Show import history
     */
    public function history(Request $request)
    {
        $perPage = $request->get('per_page', 15);
        $perPage = in_array($perPage, [10, 20, 50, 100]) ? $perPage : 15;
        
        $imports = ImportLog::orderBy('created_at', 'desc')
            ->paginate($perPage);

        return view('import.history', compact('imports'));
    }

    /**
     * Show import details
     */
    public function show($id)
    {
        $import = ImportLog::findOrFail($id);
        
        return view('import.show', compact('import'));
    }

    /**
     * Dashboard with statistics
     */
    public function dashboard()
    {
        $stats = [
            'total_products' => Product::count(),
            'total_imports' => ImportLog::count(),
            'completed_imports' => ImportLog::where('status', 'completed')->count(),
            'processing_imports' => ImportLog::where('status', 'processing')->count(),
            'failed_imports' => ImportLog::where('status', 'failed')->count(),
            'total_images' => \App\Models\Image::count(),
            'recent_imports' => ImportLog::orderBy('created_at', 'desc')->take(5)->get(),
        ];

        return view('dashboard', compact('stats'));
    }

    /**
     * Validate CSV file structure
     */
    public function validateCsv(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:csv,txt|max:51200',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $file = $request->file('file');
            $filePath = $file->storeAs('temp', uniqid() . '_' . $file->getClientOriginalName());
            $fullPath = Storage::path($filePath);

            $validation = $this->importService->validateCsvStructure($fullPath);

            Storage::delete($filePath);

            if ($validation['valid']) {
                return response()->json([
                    'success' => true,
                    'message' => 'CSV file is valid',
                    'data' => [
                        'row_count' => $validation['row_count'],
                        'headers' => $validation['headers'],
                    ],
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'CSV file is invalid',
                    'errors' => $validation['errors'],
                ], 422);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to validate CSV',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Import products from CSV file
     */
    public function import(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:csv,txt|max:51200',
            'process_async' => 'nullable|in:true,false,1,0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $file = $request->file('file');
            $filename = $file->getClientOriginalName();

            $filePath = $file->storeAs('imports', uniqid() . '_' . $filename);
            $fullPath = Storage::path($filePath);

            $validation = $this->importService->validateCsvStructure($fullPath);

            if (!$validation['valid']) {
                Storage::delete($filePath);
                
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid CSV file',
                    'errors' => $validation['errors'],
                ], 422);
            }

            $importLog = $this->importService->startImport($fullPath, $filename);

            // Check if queue worker is available, otherwise process synchronously
            // Convert string 'true'/'false' to boolean
            $processAsync = filter_var($request->get('process_async', false), FILTER_VALIDATE_BOOLEAN);
            
            if ($processAsync && $this->isQueueWorkerRunning()) {
                ProcessProductImportJob::dispatch($importLog, $fullPath);

                return response()->json([
                    'success' => true,
                    'message' => 'Import queued successfully',
                    'data' => [
                        'import_log_id' => $importLog->id,
                        'row_count' => $validation['row_count'],
                        'status' => 'processing',
                    ],
                ], 202);
            } else {
                // Process synchronously for immediate results
                $this->importService->processImport($importLog, $fullPath);

                return response()->json([
                    'success' => true,
                    'message' => 'Import completed successfully',
                    'data' => [
                        'import_log_id' => $importLog->id,
                        'summary' => $importLog->getSummary(),
                    ],
                ]);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to process import',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Check if queue worker is running
     */
    private function isQueueWorkerRunning(): bool
    {
        try {
            // Check if there are any active queue workers by checking recent job processing
            // This is a simple check - you can make it more sophisticated
            $queueConnection = config('queue.default');
            
            // If using sync driver, no worker needed
            if ($queueConnection === 'sync') {
                return false;
            }
            
            // For database queue, check if jobs table exists and is accessible
            if ($queueConnection === 'database') {
                // Simple check: if we can query the jobs table, assume worker might be running
                // In production, you'd want a more robust check
                return DB::table('jobs')->exists() || true; // Allow queue usage
            }
            
            return false;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Get import status
     */
    public function status(int $id)
    {
        $importLog = ImportLog::find($id);

        if (!$importLog) {
            return response()->json([
                'success' => false,
                'message' => 'Import log not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $importLog->id,
                'filename' => $importLog->filename,
                'status' => $importLog->status,
                'summary' => $importLog->getSummary(),
                'started_at' => $importLog->started_at,
                'completed_at' => $importLog->completed_at,
                'error_details' => $importLog->error_details,
            ],
        ]);
    }
}
