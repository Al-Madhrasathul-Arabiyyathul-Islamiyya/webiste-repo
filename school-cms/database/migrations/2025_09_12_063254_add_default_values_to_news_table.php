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
        Schema::table('news', function (Blueprint $table) {
            // Set default value for featured column
            $table->boolean('featured')->default(false)->change();
            
            // Ensure news_category_id is not nullable
            $table->unsignedBigInteger('news_category_id')->nullable(false)->change();
            
            // Ensure content_status_id is not nullable
            $table->unsignedBigInteger('content_status_id')->nullable(false)->change();
        });
        
        // Initialize existing records with default values
        DB::statement('UPDATE news SET featured = 0 WHERE featured IS NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('news', function (Blueprint $table) {
            // Remove default values (but keep constraints for data integrity)
            $table->boolean('featured')->default(null)->change();
        });
    }
};
