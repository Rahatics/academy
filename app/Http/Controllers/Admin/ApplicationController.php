<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Application;
use App\Models\Form;
use App\Models\Subject;
use App\Services\ApplicationService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ApplicationController extends Controller
{
    protected $applicationService;
    
    public function __construct(ApplicationService $applicationService)
    {
        $this->applicationService = $applicationService;
    }
    
    public function index(Request $request)
    {
        
        $query = Application::orderBy('created_at', 'desc');
        
        // Filter by form if specified
        if ($request->has('form_id') && $request->form_id) {
            $query->where('form_id', $request->form_id);
        }
        
        // Filter by status if specified
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }
        
        // Filter by date range if specified
        if ($request->has('start_date') && $request->start_date) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        
        if ($request->has('end_date') && $request->end_date) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }
        
        // Filter by search term if specified
        if ($request->has('search') && $request->search) {
            $searchTerm = $request->search;
            $query->where(function($q) use ($searchTerm) {
                $q->where('name', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('application_id', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('email', 'LIKE', "%{$searchTerm}%")
                  ->orWhere('phone', 'LIKE', "%{$searchTerm}%");
            });
        }
        
        $applications = $query->paginate(10);
        
        // Get forms for filter dropdown
        $forms = Form::where('status', 'active')->get();
        
        // Preload all subjects for efficient lookup
        $subjects = Subject::all();
        $subjectMap = [];
        foreach ($subjects as $subject) {
            $subjectMap[$subject->code] = $subject->name;
        }
        
        return view('admin.applications.index', compact('applications', 'forms', 'subjectMap'));
    }
    
    public function show(Application $application)
    {
        
        // Preload all subjects for efficient lookup
        $subjects = Subject::all();
        $subjectNames = [];
        foreach ($subjects as $subject) {
            $subjectNames[$subject->code] = $subject->name;
        }
        
        return view('admin.applications.show', compact('application', 'subjectNames'));
    }
    
    public function updateStatus(Request $request, Application $application)
    {
        
        try {
            // Log the incoming request data for debugging
            \Illuminate\Support\Facades\Log::info('Update status request data:', [
                'application_id' => $application->id,
                'request_data' => $request->all(),
                'is_ajax' => $request->ajax()
            ]);
            
            // Use the application model directly from route model binding
            $applicationModel = $application;
            

            
            $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
                'status' => 'required|in:reviewed,accepted,rejected'
            ]);
            
            if ($validator->fails()) {
                \Illuminate\Support\Facades\Log::error('Validation failed for update status:', [
                    'application_id' => $application->id,
                    'errors' => $validator->errors()->toArray(),
                    'request_data' => $request->all()
                ]);
                
                return response()->json(['success' => false, 'message' => 'Validation failed: ' . implode(', ', $validator->errors()->all())], 422);
            }
            
            $this->applicationService->updateApplicationStatus($applicationModel, $request->status);
            
            return response()->json(['success' => true, 'message' => 'আবেদনের স্ট্যাটাস আপডেট করা হয়েছে।']);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error updating application status: ' . $e->getMessage(), [
                'application_id' => $application->id ?? 'not provided',
                'status' => $request->status ?? 'not provided',
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json(['success' => false, 'message' => 'স্ট্যাটাস আপডেট করতে সমস্যা হয়েছে'], 500);
        }
    }
    
    public function bulkUpdateStatus(Request $request)
    {
        
        try {
            $request->validate([
                'application_ids' => 'required|array',
                'application_ids.*' => 'exists:applications,id',
                'status' => 'required|in:reviewed,accepted,rejected'
            ]);
            
            // Update status for all selected applications
            Application::whereIn('id', $request->application_ids)->update([
                'status' => $request->status,
                'updated_at' => now()
            ]);
            
            return response()->json(['success' => true, 'message' => 'আবেদনসমূহের স্ট্যাটাস আপডেট করা হয়েছে।']);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error updating bulk application status: ' . $e->getMessage(), [
                'application_ids' => $request->application_ids ?? 'not provided',
                'status' => $request->status ?? 'not provided',
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json(['success' => false, 'message' => 'Error updating bulk status: ' . $e->getMessage()], 500);
        }
    }
    
    public function destroy(Application $application)
    {
        // Log that we've reached this method
        \Illuminate\Support\Facades\Log::info('Destroy method called', [
            'application_id' => $application->id ?? 'not found',
            'request_method' => request()->method(),
            'request_url' => request()->url(),
            'route_parameters' => request()->route()->parameters(),
            'request_headers' => request()->headers->all(),
            'request_input' => request()->all()
        ]);
        
        try {
            // Delete associated payments first to avoid foreign key constraint issues
            $application->payments()->delete();
            
            // Delete the application
            $application->delete();
            
            // Check if this is an AJAX request
            if (request()->ajax()) {
                return response()->json(['success' => true, 'message' => 'আবেদনটি সফলভাবে মুছে ফেলা হয়েছে।']);
            }
            
            return redirect()->route('admin.applications.index')->with('success', 'আবেদনটি সফলভাবে মুছে ফেলা হয়েছে।');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error deleting application: ' . $e->getMessage(), [
                'application_id' => $application->id,
                'trace' => $e->getTraceAsString()
            ]);
            
            if (request()->ajax()) {
                return response()->json(['success' => false, 'message' => 'Error deleting application: ' . $e->getMessage()], 500);
            }
            
            return redirect()->route('admin.applications.index')->with('error', 'আবেদনটি মুছে ফেলতে সমস্যা হয়েছে: ' . $e->getMessage());
        }
    }
}