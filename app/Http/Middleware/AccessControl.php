<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class AccessControl
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $routeName = Route::currentRouteName();
        // 1. PREVENT ACCESS TO LOGIN PAGES IF ALREADY LOGGED IN
        if (in_array($routeName, ['admin_login', 'user_login'])) {
            if (Session::has('admin_id') || Session::has('user_id')) {
                return redirect()->route('dashboard');
            }
            return $next($request);
        }

        // 2. AUTH CHECK
        if (!Session::has('role_id')) {
            if (in_array($routeName, ['track_sample', 'sample_history', 'search_tracker'])) {
                return $next($request);
            }
            return to_route('user_login')->with('error', 'Please login first.');
        }

        $roleId = Session::get('role_id');

        // 3. SUPER ADMIN BYPASS
        if ($roleId == -1) {
            return $next($request);
        }

        // 3b. CONTRACT VALIDITY EXPIRY CHECK (For logged-in employees)
        if (Session::has('valid_upto') && Session::get('valid_upto')) {
            if (\Carbon\Carbon::parse(Session::get('valid_upto'))->endOfDay()->isPast()) {
                Session::flush();
                return to_route('user_login')->with('error', 'Your contract validity has expired. Login is no longer permitted. Please contact administration.');
            }
        }

        // 4. DEFINE ROUTES THAT SHOULD SKIP DB CHECK (but still need login)
        $skipPermissionRoutes = [
            // AJAX/helper routes that all logged-in users can access
            'dashboard',
            'user_logout',
            'switch_role',
            'get_districts',
            'get_groups',
            'get_tests',
            'get_primary_tests',
            'customs.search',
            'customs.search_tests',
            'customs.query',
            'customs.queue',
            'search_standards',
            'search_primary_tests',
            'search_secondary_tests',
            'create_standard',
            'create_primary_test',
            'create_secondary_test',
            'get_standards_by_ids',
            'get_primary_tests_by_ids',
            'get_secondary_tests_by_ids',
            'search_customer',
            'search_test',
            'get_group_tests_modal',
            'get_standards_by_test',
            'get_packages',
            'get_tests_by_package',
            'recent_records',
            'today_stats',
            'get_sample_details',
            'validate_field',
            'create_customer_location',
            'bulk_allot_sample',
            'quick_allot_sample',
            'bulk_sample_transfer',
            'quick_sample_transfer',
            'allot_specific_tests',
            'create_allotment',
            'allot_tests',
            'transfer_tests',
            'accept_transferred',
            'reassign',
            'history',
            'import_all_tests',
            'import_all_standards',
            'import_all_primary',
            'import_all_secondary',
            'get_test_samples_allotment',
            'view_sample_tests',
            'view_invoice',
            'view_all_invoice',
            'rejected_samples',
            'revise_test',
            'generate_combined_invoice',
            'move_test_up',
            'move_test_down',
            'bulk_update_analysis',
            'manuscript_template',
            'template_manuscript',
            'download_manuscript',
            'update_test_order',
            'reset_test_order',
            'generate_report_preview',
            'get_analyst_test_details',
            'analyst_date_samples',
            'get_formula_details',
            'get_formula_details',
            'save_raw_entry',
            'get_raw_entry',
            'save_remark',
            'pull_result',
            'download_remote_report',
            'track_sample',
            'search_tracker',
            'sample_history',
            'create_test_result',
            'update_test_standard',
            'serve_manuscript_file',
            'dispatch_sample',
            // 2FA Routes
            'profile.2fa.index',
            'profile.2fa.setup_google',
            'profile.2fa.confirm_google',
            'profile.2fa.setup_email',
            'profile.2fa.send_email_code',
            'profile.2fa.confirm_email',
            'profile.2fa.setup_mobile',
            'profile.2fa.send_mobile_code',
            'profile.2fa.confirm_mobile',
            'profile.2fa.disable',
            'profile.2fa.regenerate_recovery_codes',
            // Admin Profile Routes
            'admin.profile',
            'admin.profile.update',
            'admin.profile.password',

            // PayU Payment routes
            'payment.sample_checkout',
            'payment.payu.sample.initiate',
            'payment.payu.sample.response',
            'samples.send_payment_link',
            'wallet.payu.initiate',
            'payment.payu.wallet.response',
            'payment.payu.webhook',

            // Customer Login
            'customer.login',
            'customer.otp',
            'customer.dashboard',
            'customer.profile',
            'customer.profile.update',
            'customer.logout',
            'customer.sample_checkout',
            'customer.create_sample_order',
            'customer.verify_sample',

            'revert_allotment',
            'bulk_revert_allotment',
            'search_sample_for_allotment',
            'fetch_gst_details',

            'sample.custody.send_back',
            'sample.custody.forward',
            'sample.custody.timeline',

            // Contract Review Helpers
            'contract_standards_by_test',
            'contract_tests_by_group',

            // General utility & helper endpoints
            'contact_support',
            'admin_logout',
            'dashboard.date.samples',
            'get_all_samples_data',
            'get_manuscripts',
            'get_test_standards',
            'get_remark_suggestions',
            'save_remark_library',
            'save_remark_to_library',
            'check_test_exists',
        ];

        if (in_array($routeName, $skipPermissionRoutes)) {
            return $next($request);
        }

        // 5. ROLE-BASED PERMISSION CHECK (DB)
        $routeMap = [
            'm05_route_view'   => 'm05_role_view',
            'm05_route_create' => 'm05_role_create',
            'm05_route_edit'   => 'm05_role_edit',
            'm05_route_delete' => 'm05_role_delete',
        ];

        // Map sub-routes / actions to parent menu routes so permissions are properly inherited
        $routeAliases = [
            'contract_review_decision' => ['edit_contract_details', 'show_contract', 'view_contract_reviews'],
            'update_contract_details'  => ['edit_contract_details'],
            'print_contract_review'    => ['show_contract', 'view_contract_reviews'],
            'view-version'             => ['view_test_results'],
            'compare-versions'         => ['view_test_results'],
            'test-results.audit'       => ['view_test_results'],
            'show_manuscript'          => ['view_manuscript'],
            'edit_manuscript'          => ['update_manuscript', 'create_manuscript'],
        ];

        $checkRoutes = (array) ($routeAliases[$routeName] ?? [$routeName]);

        $isAllowed = false;
        foreach ($checkRoutes as $routeToCheck) {
            foreach ($routeMap as $routeField => $roleField) {
                $exists = DB::table('m05_menus')
                    ->where('m05_status', 'ACTIVE')
                    ->where($routeField, $routeToCheck)
                    ->whereRaw("FIND_IN_SET(?, {$roleField})", [$roleId])
                    ->exists();

                if ($exists) {
                    $isAllowed = true;
                    break 2;
                }
            }
        }

        if (!$isAllowed) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Permission denied: You are not allowed to access this module.'
                ], 403);
            }
            Session::flash('type', 'error');
            Session::flash('message', 'Permission denied: You are not allowed to access this module.');
            return redirect()->back();
        }

        return $next($request);
    }
}
