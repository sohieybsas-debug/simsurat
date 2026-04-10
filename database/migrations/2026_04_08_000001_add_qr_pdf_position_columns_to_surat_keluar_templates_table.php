<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('surat_keluar_templates', function (Blueprint $table) {
            $table->string('qr_pdf_page_mode', 20)->nullable()->after('fields_schema');
            $table->unsignedInteger('qr_pdf_page_number')->nullable()->after('qr_pdf_page_mode');
            $table->decimal('qr_pdf_x', 8, 2)->nullable()->after('qr_pdf_page_number');
            $table->decimal('qr_pdf_y', 8, 2)->nullable()->after('qr_pdf_x');
            $table->decimal('qr_pdf_width', 8, 2)->nullable()->after('qr_pdf_y');
            $table->decimal('qr_pdf_height', 8, 2)->nullable()->after('qr_pdf_width');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('surat_keluar_templates', function (Blueprint $table) {
            $table->dropColumn([
                'qr_pdf_page_mode',
                'qr_pdf_page_number',
                'qr_pdf_x',
                'qr_pdf_y',
                'qr_pdf_width',
                'qr_pdf_height',
            ]);
        });
    }
};
