<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Models\Restaurant;
use App\Models\RestaurantBranch;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class ReportController extends Controller
{
    public function __construct(
        protected ReportService $reportService
    ) {}

    public function index(Request $request)
    {
        $filters = [
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'restaurant_id' => $request->query('restaurant_id'),
            'restaurant_branch_id' => $request->query('restaurant_branch_id'),
            'delivery_id' => $request->query('delivery_id'),
            'delivery_type' => $request->query('delivery_type'),
            'status' => $request->query('status'),
            'period' => $request->query('period', 'all'),
        ];

        $reportData = $this->reportService->getReportData($filters);

        // Get filter options
        $restaurants = Restaurant::all();
        $branches = RestaurantBranch::when($filters['restaurant_id'], function ($query) use ($filters) {
            $query->where('restaurant_id', $filters['restaurant_id']);
        })->get();
        $deliveries = Delivery::with('user')->get();
        $deliveryTypes = [
            'sponsor' => 'Sponsor',
            'freelancer' => 'Freelancer',
            '3pl' => '3PL',
        ];

        return view('dashboard.reports.index', array_merge($reportData, [
            'restaurants' => $restaurants,
            'branches' => $branches,
            'deliveries' => $deliveries,
            'deliveryTypes' => $deliveryTypes,
            'filters' => $filters,
        ]));
    }

    public function restaurantIndex(Request $request)
    {
        $user = auth()->user();
        $restaurantId = $user->restaurant_id;

        abort_if(! $restaurantId, 403);

        $filters = [
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'restaurant_id' => $restaurantId,
            'restaurant_branch_id' => $request->query('restaurant_branch_id'),
            'delivery_id' => $request->query('delivery_id'),
            'delivery_type' => $request->query('delivery_type'),
            'status' => $request->query('status'),
            'period' => $request->query('period', 'all'),
        ];

        $reportData = $this->reportService->getReportData($filters);

        $restaurants = Restaurant::where('id', $restaurantId)->get();
        $branches = RestaurantBranch::where('restaurant_id', $restaurantId)->get();
        $deliveries = Delivery::with('user')->get();
        $deliveryTypes = [
            'sponsor' => 'Sponsor',
            'freelancer' => 'Freelancer',
            '3pl' => '3PL',
        ];

        return view('dashboard.reports.index', array_merge($reportData, [
            'restaurants' => $restaurants,
            'branches' => $branches,
            'deliveries' => $deliveries,
            'deliveryTypes' => $deliveryTypes,
            'filters' => $filters,
        ]));
    }

    public function branchIndex(Request $request)
    {
        $user = auth()->user();
        $branchId = $user->restaurant_branch_id;

        abort_if(! $branchId, 403);

        $branch = RestaurantBranch::with('restaurant')->findOrFail($branchId);

        $filters = [
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'restaurant_id' => $branch->restaurant_id,
            'restaurant_branch_id' => $branchId,
            'delivery_id' => $request->query('delivery_id'),
            'delivery_type' => $request->query('delivery_type'),
            'status' => $request->query('status'),
            'period' => $request->query('period', 'all'),
        ];

        $reportData = $this->reportService->getReportData($filters);

        $restaurants = Restaurant::where('id', $branch->restaurant_id)->get();
        $branches = RestaurantBranch::where('id', $branchId)->get();
        $deliveries = Delivery::with('user')->get();
        $deliveryTypes = [
            'sponsor' => 'Sponsor',
            'freelancer' => 'Freelancer',
            '3pl' => '3PL',
        ];

        return view('dashboard.reports.index', array_merge($reportData, [
            'restaurants' => $restaurants,
            'branches' => $branches,
            'deliveries' => $deliveries,
            'deliveryTypes' => $deliveryTypes,
            'filters' => $filters,
        ]));
    }

    public function export(Request $request)
    {
        $filters = [
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'restaurant_id' => $request->query('restaurant_id'),
            'restaurant_branch_id' => $request->query('restaurant_branch_id'),
            'delivery_id' => $request->query('delivery_id'),
            'delivery_type' => $request->query('delivery_type'),
            'status' => $request->query('status'),
            'period' => $request->query('period', 'all'),
        ];

        $orders = $this->reportService->getOrdersForExport($filters);

        $filename = 'reports_'.Carbon::now()->format('Y-m-d_H-i-s').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $callback = function () use ($orders) {
            $file = fopen('php://output', 'w');

            // Add BOM for UTF-8
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            // Headers
            fputcsv($file, [
                __('ID'),
                __('Client Name'),
                __('Client Phone'),
                __('Restaurant'),
                __('Branch'),
                __('Driver'),
                __('Status'),
                __('Payment Type'),
                __('Order Amount'),
                __('Created At'),
            ]);

            // Data rows
            foreach ($orders as $order) {
                fputcsv($file, [
                    $order->id,
                    $order->client?->name ?? '',
                    $order->client?->phone ?? '',
                    $order->restaurant?->name ?? '',
                    $order->restaurantBranch?->name ?? '',
                    $order->delivery?->user?->name ?? __('Unassigned'),
                    ucfirst($order->status),
                    ucfirst($order->payment_type),
                    number_format($order->order_amount, 2),
                    $order->created_at?->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($file);
        };

        return Response::stream($callback, 200, $headers);
    }
}
