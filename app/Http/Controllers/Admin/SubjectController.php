<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use App\Models\Form;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SubjectController extends Controller
{
    /**
     * Display a listing of the subjects.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $subjects = Subject::latest()->paginate(10);
        
        // Add form associations to each subject
        foreach ($subjects as $subject) {
            $subject->associatedForms = $this->getFormsUsingSubject($subject);
        }
        
        return view('admin.subjects.index', compact('subjects'));
    }

    /**
     * Get forms that use a specific subject
     *
     * @param Subject $subject
     * @return \Illuminate\Support\Collection
     */
    private function getFormsUsingSubject(Subject $subject)
    {
        // Get all active forms
        $forms = Form::where('status', 'active')->get();
        
        $associatedForms = collect();
        
        foreach ($forms as $form) {
            // Check if form has desired_subject field
            if (isset($form->fields['elements'])) {
                foreach ($form->fields['elements'] as $element) {
                    if (isset($element['fieldName']) && $element['fieldName'] === 'desired_subject') {
                        // This form uses subjects, so add it to the list
                        $associatedForms->push([
                            'id' => $form->id,
                            'name' => $form->name,
                            'fee' => $this->getSubjectFeeForForm($subject, $form)
                        ]);
                        break;
                    }
                }
            }
        }
        
        return $associatedForms;
    }

    /**
     * Get subject fee for a specific form
     *
     * @param Subject $subject
     * @param Form $form
     * @return float
     */
    private function getSubjectFeeForForm(Subject $subject, Form $form)
    {
        // Check if there's a custom fee set for this subject in this form
        $formSubjectFees = $form->fields['subject_fees'] ?? [];
        
        if (isset($formSubjectFees[$subject->code])) {
            return $formSubjectFees[$subject->code];
        }
        
        // Return default subject fee if no custom fee is set
        return $subject->fee;
    }

    /**
     * Save subject fees for forms
     *
     * @param Request $request
     * @param Subject $subject
     * @return \Illuminate\Http\Response
     */
    public function saveFormFees(Request $request, Subject $subject)
    {
        // Log the request headers for debugging
        Log::info('Form fees request headers:', [
            'X-CSRF-TOKEN' => $request->header('X-CSRF-TOKEN'),
            '_token' => $request->input('_token'),
            'all headers' => $request->headers->all(),
            'all input' => $request->all()
        ]);
        
        // Add CSRF token validation
        $request->validate([
            'form_fees' => 'array',
            'form_fees.*' => 'nullable|numeric|min:0',
            '_token' => 'required' // Validate CSRF token
        ]);

        $formFees = $request->input('form_fees', []);
        
        // Log the request for debugging
        Log::info('Saving form fees for subject: ' . $subject->id, ['form_fees' => $formFees]);
        
        // Update each form with the subject fees
        foreach ($formFees as $formId => $fee) {
            $form = Form::find($formId);
            if ($form) {
                $fields = $form->fields ?? [];
                $fields['subject_fees'] = $fields['subject_fees'] ?? [];
                
                // If fee is empty or null, remove the custom fee (use default)
                if ($fee === null || $fee === '' || (is_numeric($fee) && (float)$fee <= 0)) {
                    unset($fields['subject_fees'][$subject->code]);
                } else {
                    $fields['subject_fees'][$subject->code] = (float) $fee;
                }
                
                $form->update(['fields' => $fields]);
                
                Log::info('Updated form: ' . $form->id, ['fields' => $fields]);
            }
        }

        cache()->forget('active_subjects_list');

        // Check if the request is an AJAX request
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Form fees updated successfully']);
        }

        // For traditional form submission, redirect back with success message
        return redirect()->back()->with('success', 'Form fees updated successfully');
    }

    /**
     * Show the form for creating a new subject.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('admin.subjects.create');
    }

    /**
     * Store a newly created subject in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|unique:subjects,code|max:50',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'fee' => 'required|numeric|min:0'
        ]);

        Subject::create([
            'name' => $request->name,
            'code' => $request->code,
            'description' => $request->description,
            'is_active' => $request->is_active ?? true,
            'fee' => $request->fee ?? 0
        ]);

        cache()->forget('active_subjects_list');

        return redirect()->route('admin.subjects.index')
                        ->with('success', 'Subject created successfully.');
    }

    /**
     * Display the specified subject.
     *
     * @param  \App\Models\Subject  $subject
     * @return \Illuminate\Http\Response
     */
    public function show(Subject $subject)
    {
        return view('admin.subjects.show', compact('subject'));
    }

    /**
     * Show the form for editing the specified subject.
     *
     * @param  \App\Models\Subject  $subject
     * @return \Illuminate\Http\Response
     */
    public function edit(Subject $subject)
    {
        // Add form associations to the subject
        $subject->associatedForms = $this->getFormsUsingSubject($subject);
        
        return view('admin.subjects.edit', compact('subject'));
    }

    /**
     * Update the specified subject in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Subject  $subject
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Subject $subject)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|unique:subjects,code,'.$subject->id.'|max:50',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'fee' => 'required|numeric|min:0'
        ]);

        $subject->update([
            'name' => $request->name,
            'code' => $request->code,
            'description' => $request->description,
            'is_active' => $request->is_active ?? true,
            'fee' => $request->fee ?? 0
        ]);

        cache()->forget('active_subjects_list');

        return redirect()->route('admin.subjects.index')
                        ->with('success', 'Subject updated successfully.');
    }

    /**
     * Remove the specified subject from storage.
     *
     * @param  \App\Models\Subject  $subject
     * @return \Illuminate\Http\Response
     */
    public function destroy(Subject $subject)
    {
        $subject->delete();

        cache()->forget('active_subjects_list');

        return redirect()->route('admin.subjects.index')
                        ->with('success', 'Subject deleted successfully.');
    }

    /**
     * Update the status of the specified subject.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Subject  $subject
     * @return \Illuminate\Http\Response
     */
    public function updateStatus(Request $request, Subject $subject)
    {
        // Convert the is_active value to boolean properly
        $isActive = filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN);
        $subject->update(['is_active' => $isActive]);
        cache()->forget('active_subjects_list');

        return response()->json(['success' => true]);
    }
}