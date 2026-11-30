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
        Schema::table('tr04_sample_registrations', function (Blueprint $table) {
            if (!Schema::hasColumn('tr04_sample_registrations', 'tr04_sample_source')) {
                $table->string('tr04_sample_source', 30)->default('DIRECT')->after('tr04_be_no');
            }
            if (!Schema::hasColumn('tr04_sample_registrations', 'tr04_arn')) {
                $table->string('tr04_arn', 60)->nullable()->after('tr04_sample_source');
            }
            if (!Schema::hasColumn('tr04_sample_registrations', 'tr04_site_id')) {
                $table->string('tr04_site_id', 20)->nullable()->after('tr04_arn');
            }
            if (!Schema::hasColumn('tr04_sample_registrations', 'tr04_item_seq_no')) {
                $table->integer('tr04_item_seq_no')->nullable()->after('tr04_site_id');
            }
            if (!Schema::hasColumn('tr04_sample_registrations', 'tr04_swift_status')) {
                $table->string('tr04_swift_status', 40)->default('IN_PROGRESS')->after('tr04_item_seq_no');
            }
            if (!Schema::hasColumn('tr04_sample_registrations', 'tr04_swift_noc_type')) {
                $table->string('tr04_swift_noc_type', 20)->nullable()->after('tr04_swift_status');
            }
            if (!Schema::hasColumn('tr04_sample_registrations', 'tr04_swift_released_at')) {
                $table->timestamp('tr04_swift_released_at')->nullable()->after('tr04_swift_noc_type');
            }
        });

        Schema::table('tr05_sample_tests', function (Blueprint $table) {
            if (!Schema::hasColumn('tr05_sample_tests', 'tr05_customs_suggested')) {
                $table->boolean('tr05_customs_suggested')->default(false)->after('tr05_standard_qualifier');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tr04_sample_registrations', function (Blueprint $table) {
            $table->dropColumn([
                'tr04_sample_source',
                'tr04_arn',
                'tr04_site_id',
                'tr04_item_seq_no',
                'tr04_swift_status',
                'tr04_swift_noc_type',
                'tr04_swift_released_at',
            ]);
        });

        Schema::table('tr05_sample_tests', function (Blueprint $table) {
            $table->dropColumn(['tr05_customs_suggested']);
        });
    }
};
