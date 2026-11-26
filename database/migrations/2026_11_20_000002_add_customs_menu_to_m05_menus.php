<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Check if menu already exists
        $exists = DB::table('m05_menus')->where('m05_route_view', 'customs.inward')->exists();
        if (!$exists) {
            $maxOrder = DB::table('m05_menus')->where('m05_parent_id', 19)->max('m05_order_by') ?? 10;
            
            DB::table('m05_menus')->insert([
                'm05_title'         => 'Customs SWIFT Inward',
                'm05_route_view'    => 'customs.inward',
                'm05_route_create'  => 'customs.register',
                'm05_route_edit'    => null,
                'm05_route_delete'  => null,
                'm05_role_view'     => '1,2,3,4,5,6,7,8,9,10', // Accessible to all roles
                'm05_role_create'   => '1,2,3,4,5,6',
                'm05_role_edit'     => '1,2',
                'm05_role_delete'   => '1',
                'm05_icon'          => 'icon ni ni-shield-check',
                'm05_parent_id'     => 19, // Sample Registration
                'm05_order_by'      => $maxOrder + 1,
                'm05_is_default'    => null,
                'm05_has_submenu'   => 'NO',
                'm05_status'        => 'ACTIVE',
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('m05_menus')->where('m05_route_view', 'customs.inward')->delete();
    }
};
