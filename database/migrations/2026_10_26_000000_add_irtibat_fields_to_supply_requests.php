<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('supply_requests', function (Blueprint $table) {
            $table->string('irtibat_number')->nullable()->after('fiscal_year');
            $table->date('irtibat_date')->nullable()->after('irtibat_number');
        });
    }

    public function down(): void
    {
        Schema::table('supply_requests', function (Blueprint $table) {
            $table->dropColumn(['irtibat_number', 'irtibat_date']);
        });
    }
};
