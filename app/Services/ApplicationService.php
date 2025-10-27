<?php

namespace App\Services;

use App\Models\Application;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class ApplicationService
{
    /**
     * Create a new application
     *
     * @param array $data
     * @return Application
     */
    public function createApplication(array $data)
    {
        // Generate unique application ID
        $applicationId = $this->generateUniqueApplicationId();
        
        // Create the application
        $application = new Application();
        $application->name = $data['name'];
        $application->email = $data['email'];
        $application->phone = $data['phone'];
        $application->address = $data['address'];
        $application->date_of_birth = $data['dob'];
        $application->occupation = $data['occupation'];
        $application->skills = $data['skills'] ?? null;
        $application->experience = $data['experience'] ?? null;
        $application->motivation = $data['motivation'];
        $application->reference = $data['reference'] ?? null;
        $application->subject = $data['subject'] ?? null;
        $application->academic_class = $data['academic_class'] ?? null;
        $application->gender = $data['gender'] ?? null;
        $application->form_title = $data['form_title'] ?? null;
        $application->application_id = $applicationId;
        $application->status = 'pending';
        $application->save();
        
        return $application;
    }
    
    /**
     * Generate a unique application ID
     *
     * @return string
     */
    private function generateUniqueApplicationId()
    {
        $applicationId = 'APP-' . date('Y') . '-' . strtoupper(Str::random(6));
        
        // Check if application ID already exists
        while (Application::where('application_id', $applicationId)->exists()) {
            $applicationId = 'APP-' . date('Y') . '-' . strtoupper(Str::random(6));
        }
        
        return $applicationId;
    }
    
    /**
     * Get application by ID or email
     *
     * @param string $identifier
     * @return Application|null
     */
    public function getApplicationByIdentifier($identifier)
    {
        return Application::where('application_id', $identifier)
            ->orWhere('email', $identifier)
            ->first();
    }
    
    /**
     * Update application status
     *
     * @param Application $application
     * @param string $status
     * @return Application
     */
    public function updateApplicationStatus(Application $application, $status)
    {
        try {
            \Illuminate\Support\Facades\Log::info('Updating application status in service:', [
                'application_id' => $application->id,
                'current_status' => $application->status,
                'new_status' => $status
            ]);
            
            $application->status = $status;
            $result = $application->save();
            
            \Illuminate\Support\Facades\Log::info('Application status updated result:', [
                'application_id' => $application->id,
                'result' => $result
            ]);
            
            return $application;
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error in ApplicationService@updateApplicationStatus: ' . $e->getMessage(), [
                'application_id' => $application->id,
                'status' => $status,
                'trace' => $e->getTraceAsString()
            ]);
            
            throw $e;
        }
    }
}