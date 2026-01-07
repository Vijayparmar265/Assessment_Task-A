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
        Schema::table('images', function (Blueprint $table) {
            // Add variant column as alias for variant_type
            $table->string('variant')->nullable()->after('imageable_id');
            
            // Add size column as alias for file_size
            $table->unsignedBigInteger('size')->nullable()->after('height');
        });
        
        // Copy existing data from variant_type to variant
        DB::table('images')->update([
            'variant' => DB::raw('variant_type'),
            'size' => DB::raw('file_size')
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('images', function (Blueprint $table) {
            $table->dropColumn(['variant', 'size']);
        });
    }
};
