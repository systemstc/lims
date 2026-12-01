<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tr06_payment_links', function (Blueprint $table) {
            if (!Schema::hasColumn('tr06_payment_links', 'tr06_reference_no')) {
                $table->string('tr06_reference_no', 60)->nullable()->after('tr06_token')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('tr06_payment_links', function (Blueprint $table) {
            if (Schema::hasColumn('tr06_payment_links', 'tr06_reference_no')) {
                $table->dropColumn('tr06_reference_no');
            }
        });
    }
};
