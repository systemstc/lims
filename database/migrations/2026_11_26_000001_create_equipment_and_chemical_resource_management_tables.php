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
        // 1. Equipment Categories Master (m25_equipment_categories)
        if (!Schema::hasTable('m25_equipment_categories')) {
            Schema::create('m25_equipment_categories', function (Blueprint $table) {
                $table->increments('m25_category_id');
                $table->string('m25_name', 150)->unique();
                $table->text('m25_description')->nullable();
                $table->enum('m25_status', ['ACTIVE', 'INACTIVE'])->default('ACTIVE');
                $table->timestamps();
            });

            // Seed default initial categories from Annexure A of FRS
            DB::table('m25_equipment_categories')->insert([
                ['m25_name' => 'Physical Testing Equipment', 'm25_description' => 'Equipment for tensile strength, tear, burst, etc.', 'created_at' => now(), 'updated_at' => now()],
                ['m25_name' => 'Chemical Testing Equipment', 'm25_description' => 'Spectrophotometers, pH meters, extraction units, etc.', 'created_at' => now(), 'updated_at' => now()],
                ['m25_name' => 'Colour Fastness Testing Equipment', 'm25_description' => 'Crockmeters, Launder-o-meters, Xenon Arc, etc.', 'created_at' => now(), 'updated_at' => now()],
                ['m25_name' => 'Fibre Testing Equipment', 'm25_description' => 'Microscopes, fineness testers, maturity meters, etc.', 'created_at' => now(), 'updated_at' => now()],
                ['m25_name' => 'Environmental Conditioning Equipment', 'm25_description' => 'Conditioning chambers, humidity cabinets, ovens, etc.', 'created_at' => now(), 'updated_at' => now()],
                ['m25_name' => 'Measuring Instruments', 'm25_description' => 'Analytical balances, thermometers, hygrometers, stopwatches, etc.', 'created_at' => now(), 'updated_at' => now()],
                ['m25_name' => 'Laboratory Supporting Equipment', 'm25_description' => 'Water baths, stirrers, vortex mixers, centrifuges, etc.', 'created_at' => now(), 'updated_at' => now()],
                ['m25_name' => 'Laboratory Utilities', 'm25_description' => 'Water purification systems, fume hoods, compressors, etc.', 'created_at' => now(), 'updated_at' => now()],
                ['m25_name' => 'Safety Equipment', 'm25_description' => 'Eye wash stations, safety showers, fire safety gear, etc.', 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        // 2. Equipment Master (m26_equipment_master)
        if (!Schema::hasTable('m26_equipment_master')) {
            Schema::create('m26_equipment_master', function (Blueprint $table) {
                $table->bigIncrements('m26_equipment_id');
                $table->string('m26_equipment_code', 50)->unique();
                $table->unsignedInteger('m04_ro_id')->index(); // Regional Lab
                $table->unsignedInteger('m25_category_id')->index();
                $table->string('m26_name', 255);
                $table->string('m26_manufacturer', 150);
                $table->string('m26_model', 100);
                $table->string('m26_serial_number', 100);
                $table->date('m26_purchase_date')->nullable();
                $table->decimal('m26_purchase_value', 14, 2)->nullable();
                $table->string('m26_po_reference', 100)->nullable();
                $table->date('m26_installation_date')->nullable();
                $table->date('m26_commissioning_date')->nullable();
                $table->string('m26_location_room', 100);
                $table->unsignedBigInteger('m06_custodian_id')->nullable()->index();
                $table->text('m26_technical_specs')->nullable();
                
                // Calibration configuration
                $table->enum('m26_is_calibration_required', ['YES', 'NO'])->default('YES');
                $table->unsignedInteger('m26_calibration_interval_days')->default(365);
                $table->date('m26_next_calibration_due')->nullable()->index();
                $table->date('m26_last_calibrated_at')->nullable();
                
                // Preventive maintenance configuration
                $table->enum('m26_is_pm_required', ['YES', 'NO'])->default('YES');
                $table->unsignedInteger('m26_pm_interval_days')->default(90);
                $table->date('m26_next_pm_due')->nullable()->index();
                $table->date('m26_last_pm_at')->nullable();
                
                // Warranty & AMC
                $table->date('m26_warranty_expiry')->nullable();
                $table->text('m26_amc_details')->nullable();
                
                // Documents & Files
                $table->string('m26_operating_manual_path', 255)->nullable();
                $table->string('m26_sop_document_path', 255)->nullable();
                $table->string('m26_photo_path', 255)->nullable();
                $table->string('m26_qr_code_path', 255)->nullable();
                
                $table->enum('m26_equipment_type', ['TESTING', 'SUPPORTING', 'UTILITY'])->default('TESTING');
                $table->enum('m26_status', [
                    'UNDER_PROCUREMENT', 'RECEIVED', 'UNDER_INSTALLATION', 'UNDER_COMMISSIONING',
                    'ACTIVE', 'CALIBRATION_DUE', 'UNDER_MAINTENANCE', 'UNDER_VERIFICATION',
                    'BREAKDOWN', 'QUARANTINED', 'RETIRED', 'DISPOSED'
                ])->default('ACTIVE')->index();
                
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }

        // 3. Equipment Calibration Records (tr12_equipment_calibrations)
        if (!Schema::hasTable('tr12_equipment_calibrations')) {
            Schema::create('tr12_equipment_calibrations', function (Blueprint $table) {
                $table->bigIncrements('tr12_calibration_id');
                $table->unsignedBigInteger('m26_equipment_id')->index();
                $table->unsignedInteger('m04_ro_id')->index();
                $table->enum('tr12_calibration_type', ['INTERNAL', 'EXTERNAL'])->default('EXTERNAL');
                $table->string('tr12_agency_name', 200);
                $table->string('tr12_agency_nabl_accr_no', 100)->nullable();
                $table->string('tr12_certificate_number', 100);
                $table->date('tr12_calibration_date');
                $table->date('tr12_valid_upto')->index();
                $table->string('tr12_method_standard', 200)->nullable();
                $table->string('tr12_measurement_range', 200)->nullable();
                $table->string('tr12_uncertainty', 200)->nullable();
                $table->text('tr12_acceptance_criteria')->nullable();
                $table->enum('tr12_overall_result', [
                    'WITHIN_LIMITS', 'OUTSIDE_LIMITS', 'REQUIRES_TECHNICAL_REVIEW',
                    'CALIBRATION_INCOMPLETE', 'NOT_APPLICABLE'
                ])->default('WITHIN_LIMITS');
                $table->string('tr12_certificate_file', 255)->nullable();
                $table->text('tr12_adjustments_done')->nullable();
                $table->unsignedBigInteger('m06_reviewed_by')->nullable();
                $table->unsignedBigInteger('m06_approved_by')->nullable();
                $table->enum('tr12_approval_status', ['PENDING', 'APPROVED', 'REJECTED'])->default('PENDING')->index();
                $table->text('tr12_approval_remarks')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        // 4. Chemical Categories Master (m28_chemical_categories)
        if (!Schema::hasTable('m28_chemical_categories')) {
            Schema::create('m28_chemical_categories', function (Blueprint $table) {
                $table->increments('m28_category_id');
                $table->string('m28_name', 150)->unique();
                $table->text('m28_description')->nullable();
                $table->enum('m28_status', ['ACTIVE', 'INACTIVE'])->default('ACTIVE');
                $table->timestamps();
            });

            // Seed default categories from Annexure A of FRS
            DB::table('m28_chemical_categories')->insert([
                ['m28_name' => 'Acids', 'm28_description' => 'Hydrochloric, Sulphuric, Nitric, Acetic, etc.', 'created_at' => now(), 'updated_at' => now()],
                ['m28_name' => 'Alkalis', 'm28_description' => 'Sodium hydroxide, Potassium hydroxide, Ammonia, etc.', 'created_at' => now(), 'updated_at' => now()],
                ['m28_name' => 'Solvents', 'm28_description' => 'Acetone, Ethanol, Methanol, Dimethylformamide, etc.', 'created_at' => now(), 'updated_at' => now()],
                ['m28_name' => 'Salts', 'm28_description' => 'Sodium chloride, Sodium sulphate, Ammonium acetate, etc.', 'created_at' => now(), 'updated_at' => now()],
                ['m28_name' => 'Dyes and Pigments', 'm28_description' => 'Standard staining dyes and reference pigments', 'created_at' => now(), 'updated_at' => now()],
                ['m28_name' => 'Indicators', 'm28_description' => 'Phenolphthalein, Methyl orange, pH indicators, etc.', 'created_at' => now(), 'updated_at' => now()],
                ['m28_name' => 'Reagents', 'm28_description' => 'Specialized analytical testing reagents', 'created_at' => now(), 'updated_at' => now()],
                ['m28_name' => 'Standard Solutions', 'm28_description' => 'Certified volumetric standard solutions', 'created_at' => now(), 'updated_at' => now()],
                ['m28_name' => 'Buffer Solutions', 'm28_description' => 'pH calibration and working buffer solutions', 'created_at' => now(), 'updated_at' => now()],
                ['m28_name' => 'Cleaning Agents', 'm28_description' => 'Laboratory grade detergents and neutralizers', 'created_at' => now(), 'updated_at' => now()],
                ['m28_name' => 'Other Laboratory Chemicals', 'm28_description' => 'General purpose chemicals', 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        // 5. Chemical Master (m27_chemical_master)
        if (!Schema::hasTable('m27_chemical_master')) {
            Schema::create('m27_chemical_master', function (Blueprint $table) {
                $table->bigIncrements('m27_chemical_id');
                $table->string('m27_chemical_code', 50)->unique();
                $table->unsignedInteger('m28_category_id')->index();
                $table->string('m27_name', 255);
                $table->string('m27_common_name', 255)->nullable();
                $table->text('m27_synonyms')->nullable();
                $table->string('m27_cas_number', 50)->nullable()->index();
                $table->string('m27_formula', 100)->nullable();
                $table->decimal('m27_molecular_weight', 10, 4)->nullable();
                $table->string('m27_grade', 100)->nullable(); // AR, LR, HPLC, Analytical, etc.
                $table->string('m27_purity_percent', 50)->nullable();
                $table->enum('m27_physical_state', ['SOLID', 'LIQUID', 'GAS'])->default('LIQUID');
                $table->string('m27_uom', 20)->default('mL'); // mL, L, g, kg, etc.
                $table->json('m27_ghs_hazard_symbols')->nullable(); // Pictogram keys
                $table->string('m27_hazard_classification', 255)->nullable();
                $table->string('m27_storage_condition', 150)->nullable(); // Ambient, 2-8°C, Flammables Cabinet, Acid Cabinet
                $table->text('m27_incompatibility_notes')->nullable();
                $table->decimal('m27_min_stock_level', 12, 4)->default(0);
                $table->decimal('m27_max_stock_level', 12, 4)->default(0);
                $table->string('m27_preferred_supplier', 150)->nullable();
                $table->string('m27_sds_file_path', 255)->nullable();
                $table->string('m27_sds_version', 50)->nullable();
                $table->enum('m27_status', ['ACTIVE', 'INACTIVE'])->default('ACTIVE')->index();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        // 6. Chemical Stock Lots (tr15_chemical_receipt_lots)
        if (!Schema::hasTable('tr15_chemical_receipt_lots')) {
            Schema::create('tr15_chemical_receipt_lots', function (Blueprint $table) {
                $table->bigIncrements('tr15_stock_lot_id');
                $table->string('tr15_lot_number', 50)->unique(); // e.g. LOT-MUM-2026-0001
                $table->unsignedBigInteger('m27_chemical_id')->index();
                $table->unsignedInteger('m04_ro_id')->index();
                $table->string('tr15_supplier_name', 150);
                $table->string('tr15_manufacturer', 150);
                $table->string('tr15_mfg_batch_no', 100)->index(); // Manufacturer batch
                $table->string('tr15_po_reference', 100)->nullable();
                $table->string('tr15_invoice_reference', 100)->nullable();
                $table->decimal('tr15_quantity_received', 12, 4);
                $table->decimal('tr15_current_quantity', 12, 4)->default(0)->index();
                $table->string('tr15_uom', 20);
                $table->date('tr15_receipt_date');
                $table->date('tr15_mfg_date')->nullable();
                $table->date('tr15_expiry_date')->index(); // Crucial for FEFO
                $table->date('tr15_retest_date')->nullable();
                $table->date('tr15_container_opened_date')->nullable();
                $table->date('tr15_in_use_expiry_date')->nullable();
                $table->string('tr15_storage_location', 150);
                $table->string('tr15_coa_file_path', 255)->nullable();
                $table->enum('tr15_acceptance_status', ['QUARANTINED', 'ACCEPTED', 'REJECTED'])->default('QUARANTINED')->index();
                $table->text('tr15_rejection_reason')->nullable();
                $table->unsignedBigInteger('m06_received_by')->nullable();
                $table->unsignedBigInteger('m06_accepted_by')->nullable();
                $table->timestamps();
            });
        }

        // 7. Chemical Stock Transactions (tr16_chemical_stock_transactions) - Immutable Ledger
        if (!Schema::hasTable('tr16_chemical_stock_transactions')) {
            Schema::create('tr16_chemical_stock_transactions', function (Blueprint $table) {
                $table->bigIncrements('tr16_tx_id');
                $table->unsignedBigInteger('tr15_stock_lot_id')->index();
                $table->unsignedInteger('m04_ro_id')->index();
                $table->enum('tr16_tx_type', [
                    'RECEIPT', 'ISSUE', 'CONSUMPTION', 'RETURN',
                    'ADJUSTMENT', 'TRANSFER_OUT', 'TRANSFER_IN', 'DISPOSAL'
                ])->index();
                $table->decimal('tr16_quantity', 12, 4); // Signed quantity
                $table->decimal('tr16_balance_after', 12, 4);
                $table->string('tr04_reference_id', 100)->nullable()->index(); // Sample Reference
                $table->unsignedInteger('m12_test_number')->nullable()->index();
                $table->unsignedBigInteger('m06_user_id')->nullable();
                $table->unsignedBigInteger('m06_authorized_by')->nullable();
                $table->string('tr16_purpose', 255)->nullable();
                $table->text('tr16_remarks')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        // 8. Chemical Solution Preparations (tr17_chemical_solution_preparations)
        if (!Schema::hasTable('tr17_chemical_solution_preparations')) {
            Schema::create('tr17_chemical_solution_preparations', function (Blueprint $table) {
                $table->bigIncrements('tr17_prep_id');
                $table->string('tr17_prep_code', 50)->unique();
                $table->unsignedInteger('m04_ro_id')->index();
                $table->string('tr17_solution_name', 255);
                $table->string('tr17_sop_reference', 100)->nullable();
                $table->string('tr17_concentration_normality', 100)->nullable();
                $table->date('tr17_prepared_date');
                $table->date('tr17_expiry_date')->index();
                $table->string('tr17_storage_conditions', 150)->nullable();
                $table->decimal('tr17_total_volume', 12, 4);
                $table->decimal('tr17_available_volume', 12, 4)->default(0);
                $table->string('tr17_uom', 20)->default('mL');
                $table->unsignedBigInteger('m06_prepared_by')->nullable();
                $table->unsignedBigInteger('m06_verified_by')->nullable();
                $table->enum('tr17_status', ['ACTIVE', 'EXPIRED', 'EXHAUSTED', 'QUARANTINED'])->default('ACTIVE')->index();
                $table->text('tr17_notes')->nullable();
                $table->timestamps();
            });
        }

        // 9. Solution Preparation Inputs (tr17_solution_parent_lots)
        if (!Schema::hasTable('tr17_solution_parent_lots')) {
            Schema::create('tr17_solution_parent_lots', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('tr17_prep_id')->index();
                $table->unsignedBigInteger('tr15_stock_lot_id')->index();
                $table->decimal('quantity_used', 12, 4);
                $table->string('uom', 20);
                $table->timestamps();
            });
        }

        // 10. Seed Menu in m05_menus for Sidebar Navigation
        $parentMenu = DB::table('m05_menus')->where('m05_title', 'Resource Management')->first();
        if (!$parentMenu) {
            $maxOrder = DB::table('m05_menus')->whereNull('m05_parent_id')->max('m05_order_by') ?? 10;
            $parentMenuId = DB::table('m05_menus')->insertGetId([
                'm05_title'         => 'Resource Management',
                'm05_route_view'    => 'equipment.index',
                'm05_route_create'  => null,
                'm05_route_edit'    => null,
                'm05_route_delete'  => null,
                'm05_role_view'     => '1,2,3,4,5,6,7,8,9,10',
                'm05_role_create'   => '1,2,3,4,5,6',
                'm05_role_edit'     => '1,2',
                'm05_role_delete'   => '1',
                'm05_icon'          => 'icon ni ni-box-view',
                'm05_parent_id'     => null,
                'm05_order_by'      => $maxOrder + 1,
                'm05_is_default'    => null,
                'm05_has_submenu'   => 'YES',
                'm05_status'        => 'ACTIVE',
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);

            // Add submenus
            $submenus = [
                ['title' => 'Equipment Register', 'route' => 'equipment.index', 'icon' => 'icon ni ni-puzzle'],
                ['title' => 'Calibration Register', 'route' => 'calibration.index', 'icon' => 'icon ni ni-check-circle-cut'],
                ['title' => 'Chemical Catalog', 'route' => 'chemicals.index', 'icon' => 'icon ni ni-flask'],
                ['title' => 'Chemical Stock & Lots', 'route' => 'chemical-inventory.index', 'icon' => 'icon ni ni-package'],
                ['title' => 'Prepared Solutions', 'route' => 'solutions.index', 'icon' => 'icon ni ni-opt-dot'],
                ['title' => 'Stock Transactions', 'route' => 'chemical-transactions.index', 'icon' => 'icon ni ni-reports'],
            ];

            foreach ($submenus as $idx => $sm) {
                DB::table('m05_menus')->insert([
                    'm05_title'         => $sm['title'],
                    'm05_route_view'    => $sm['route'],
                    'm05_route_create'  => null,
                    'm05_route_edit'    => null,
                    'm05_route_delete'  => null,
                    'm05_role_view'     => '1,2,3,4,5,6,7,8,9,10',
                    'm05_role_create'   => '1,2,3,4,5,6',
                    'm05_role_edit'     => '1,2',
                    'm05_role_delete'   => '1',
                    'm05_icon'          => $sm['icon'],
                    'm05_parent_id'     => $parentMenuId,
                    'm05_order_by'      => $idx + 1,
                    'm05_is_default'    => null,
                    'm05_has_submenu'   => 'NO',
                    'm05_status'        => 'ACTIVE',
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $parent = DB::table('m05_menus')->where('m05_title', 'Resource Management')->first();
        if ($parent) {
            DB::table('m05_menus')->where('m05_parent_id', $parent->m05_menu_id)->delete();
            DB::table('m05_menus')->where('m05_menu_id', $parent->m05_menu_id)->delete();
        }

        Schema::dropIfExists('tr17_solution_parent_lots');
        Schema::dropIfExists('tr17_chemical_solution_preparations');
        Schema::dropIfExists('tr16_chemical_stock_transactions');
        Schema::dropIfExists('tr15_chemical_receipt_lots');
        Schema::dropIfExists('m27_chemical_master');
        Schema::dropIfExists('m28_chemical_categories');
        Schema::dropIfExists('tr12_equipment_calibrations');
        Schema::dropIfExists('m26_equipment_master');
        Schema::dropIfExists('m25_equipment_categories');
    }
};
