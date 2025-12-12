<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Update existing records to store image type instead of model name
        $images = DB::table('images')
            ->join('uploads', 'images.upload_id', '=', 'uploads.id')
            ->where('images.imageable_type', 'LIKE', 'App%')
            ->select('images.id', 'uploads.mime_type')
            ->get();
        
        $count = 0;
        foreach ($images as $image) {
            $imageType = str_replace('image/', '', $image->mime_type);
            DB::table('images')
                ->where('id', $image->id)
                ->update(['imageable_type' => $imageType]);
            $count++;
        }
        
        echo "Updated {$count} image records to store image type instead of model name.\n";
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // This cannot be easily reversed as we don't know which model each image belonged to
        // You would need to manually restore from backup if needed
        echo "WARNING: This migration cannot be automatically reversed.\n";
        echo "Please restore from backup if you need to revert this change.\n";
    }
};
