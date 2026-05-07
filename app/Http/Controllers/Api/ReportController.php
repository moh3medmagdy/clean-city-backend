<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Report\CreateReportRequest;
use App\Http\Resources\ReportResource;
use App\Models\Report;
use App\Models\ReportImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReportController extends Controller
{
    /**
     * List all reports (with filters)
     */
    public function index(Request $request): JsonResponse
    {
        $query = Report::with(['user', 'images'])
            ->when($request->input('status'), fn($q, $status) => $q->where('status', $status))
            ->when($request->input('city'), fn($q, $city) => $q->where('address', 'like', "%$city%"))
            ->when($request->input('category'), fn($q, $cat) => $q->where('category', $cat))
            ->when($request->input('severity'), fn($q, $sev) => $q->where('severity', $sev));

        $reports = $query->latest()->paginate(10);

        return response()->json([
            'success' => true,
            'data' => ReportResource::collection($reports),
            'meta' => [
                'current_page' => $reports->currentPage(),
                'last_page' => $reports->lastPage(),
                'total' => $reports->total(),
            ]
        ]);
    }

    /**
     * Create new report
     */
    public function store(CreateReportRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $report = Report::create([
            'user_id' => $request->user()->id,
            'lat' => $validated['lat'],
            'lng' => $validated['lng'],
            'address' => $validated['address'],
            'description' => $validated['description'],
            'category' => $validated['category'],
            'severity' => $validated['severity'],
            'status' => 'pending',
        ]);

        // Handle images upload
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $index => $image) {
                $path = $image->store('reports', 'public');
                
                ReportImage::create([
                    'report_id' => $report->id,
                    'image_path' => $path,
                    'is_primary' => $index === 0,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Report created successfully.',
            'data' => new ReportResource($report->load(['user', 'images'])),
        ], 201);
    }

    /**
     * Show single report
     */
    public function show(Report $report): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new ReportResource($report->load(['user', 'images'])),
        ]);
    }

    /**
     * Update report status
     */
    public function updateStatus(Request $request, Report $report): JsonResponse
    {
        $request->validate([
            'status' => ['required', 'in:pending,assigned,in_progress,resolved,rejected'],
        ]);

        $report->update([
            'status' => $request->input('status'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Status updated.',
            'data' => new ReportResource($report->fresh()),
        ]);
    }

    /**
     * My reports
     */
    public function myReports(Request $request): JsonResponse
    {
        $reports = $request->user()->reports()
            ->with(['images'])
            ->when($request->input('status'), fn($q, $s) => $q->where('status', $s))
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'data' => ReportResource::collection($reports),
        ]);
    }
}