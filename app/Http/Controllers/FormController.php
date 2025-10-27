<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\Form;
use App\Models\Application;
use App\Models\Subject;
use App\Services\PricingService;
use Illuminate\Support\Facades\Config;
use HTMLPurifier;
use HTMLPurifier_Config;

class FormController extends Controller
{
    /**
     * Display the specified form for public viewing
     */
    public function show(Form $form)
    {
        // Check if form is active
        if ($form->status !== 'active') {
            abort(404);
        }

        // Per-form advanced settings (stored inside fields.settings) handling
        $settings = $form->fields['settings'] ?? [];
        // Active date gate: if configured and not yet reached -> 404 (or could show a friendly page)
        if (!empty($settings['activeDate'])) {
            try {
                $activeDate = \Carbon\Carbon::parse($settings['activeDate'])->startOfDay();
                if (now()->lt($activeDate)) {
                    abort(404); // not yet open
                }
            } catch (\Exception $e) {
                // Ignore malformed date; proceed
            }
        }

        // Load divisions data from JSON file with caching + robust path resolution
        $divisions = cache()->remember('form_divisions_data_' . md5(serialize([
            base_path('locations.json'),
            public_path('locations.json'),
            resource_path('data/locations.json')
        ])), now()->addHours(24), function() {
            $possiblePaths = [
                base_path('locations.json'),             // project root
                public_path('locations.json'),           // public copy (if any)
                resource_path('data/locations.json'),    // potential future relocation
            ];
            
            $foundPath = null;
            foreach ($possiblePaths as $p) {
                if (is_file($p)) { 
                    $foundPath = $p; 
                    break; 
                }
            }
            
            if (!$foundPath) {
                Log::error('Locations JSON file not found in any expected path', $possiblePaths);
                return [];
            }
            
            // Use file caching for better performance
            $cacheKey = 'divisions_data_' . md5_file($foundPath);
            $cachedData = cache()->get($cacheKey);
            
            if ($cachedData) {
                return $cachedData;
            }
            
            $raw = file_get_contents($foundPath);
            $json = json_decode($raw, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::error('Error decoding locations JSON: '.json_last_error_msg());
                return [];
            }
            
            if (!isset($json['divisions']) || !is_array($json['divisions'])) {
                Log::error('Divisions key missing or invalid in locations JSON');
                return [];
            }
            
            Log::info('Divisions loaded: '.count($json['divisions']).' (path: '.$foundPath.')');
            
            // Cache the parsed data
            cache()->put($cacheKey, $json['divisions'], now()->addHours(24));
            
            return $json['divisions'];
        });

        // Load active subjects for dynamic multi-select.
        // Improvement: do NOT cache an empty collection (common first-load issue right after fresh migrate before seeding).
        // This prevents the form from being "stuck" without the multi-select until TTL expiry.
        $subjects = cache()->get('active_subjects_list');
        // If cache miss OR cached empty collection -> refresh
        if(!$subjects || ($subjects instanceof \Illuminate\Support\Collection && $subjects->isEmpty())) {
            // Include fee so front-end can show per-subject cost & dynamic total
            $freshSubjects = Subject::where('is_active', true)->orderBy('id')->get(['id','name','code','fee']);
            if($freshSubjects->count()) {
                cache()->put('active_subjects_list', $freshSubjects, now()->addHours(6));
            }
            $subjects = $freshSubjects; // Use fresh result (even if still empty)
        }

        return view('forms.show', compact('form', 'divisions','subjects'));
    }

    /**
     * Handle form submission
     */
    public function submit(Request $request, Form $form)
    {
        // Check if form is active
        if ($form->status !== 'active') {
            abort(404);
        }

        // Laravel's built-in CSRF validation is sufficient
        // The custom validation was causing issues with token expiration logic

        $settings = $form->fields['settings'] ?? [];
        // Re-apply activeDate gate server-side for submission
        if (!empty($settings['activeDate'])) {
            try {
                $activeDate = \Carbon\Carbon::parse($settings['activeDate'])->startOfDay();
                if (now()->lt($activeDate)) {
                    abort(404);
                }
            } catch (\Exception $e) {}
        }

        // Build dynamic validation rules based on form definition
        $elements = $form->fields['elements'] ?? [];
        $rules = [];
        $haveAddressSection = false;
        $addressRequired = false;
        $desiredSubjectRequired = false;
        foreach($elements as $el) {
            $fieldName = $el['fieldName'] ?? null;
            if(!$fieldName) continue;
            $type = $el['type'] ?? 'text';
            $isRequired = false;
            if(array_key_exists('required',$el)) {
                $val = $el['required'];
                $isRequired = is_bool($val) ? $val : filter_var($val, FILTER_VALIDATE_BOOLEAN);
            }
            // Track special cases
            if($fieldName === 'address') {
                $haveAddressSection = true;
                $addressRequired = $isRequired;
                continue; // actual atomic address fields handled below (division/district/upazila/detailed_address)
            }
            if($fieldName === 'desired_subject') {
                $desiredSubjectRequired = $isRequired;
                // Will add rule after loop (needs min constraint if required)
                continue;
            }
            // Map basic rule by type
            if($type === 'email') {
                $rules[$fieldName] = ($isRequired ? 'required|' : 'nullable|').'email|max:255';
            } elseif($type === 'number') {
                $rules[$fieldName] = ($isRequired ? 'required|' : 'nullable|').'numeric';
            } elseif($type === 'textarea') {
                $rules[$fieldName] = ($isRequired ? 'required|' : 'nullable|').'string';
            } elseif($type === 'select' || $type === 'radio') {
                $rules[$fieldName] = ($isRequired ? 'required' : 'nullable');
            } elseif($type === 'checkbox') {
                // Single boolean style checkbox
                $rules[$fieldName] = ($isRequired ? 'accepted' : 'nullable');
            } elseif($type === 'file') {
                $rules[$fieldName] = ($isRequired ? 'required|' : 'nullable|').'file|max:5120'; // 5MB default
            } elseif($type === 'date') {
                $rules[$fieldName] = ($isRequired ? 'required|' : 'nullable|').'date';
            } else { // text or fallback
                $rules[$fieldName] = ($isRequired ? 'required|' : 'nullable|').'string|max:255';
            }
        }

        // Address atomic fields (only when section present)
        if($haveAddressSection) {
            $addrRule = $addressRequired ? 'required' : 'nullable';
            $rules['division'] = $addrRule.'|string|max:100';
            $rules['district'] = $addrRule.'|string|max:100';
            $rules['upazila'] = $addrRule.'|string|max:100';
            $rules['detailed_address'] = $addrRule.'|string|max:500';
        }

        // Desired subjects rule
        if($desiredSubjectRequired) {
            $rules['desired_subject'] = 'array|min:1';
            $rules['desired_subject.*'] = 'string|distinct';
        } elseif($request->has('desired_subject')) {
            // Optional but if present ensure array of strings
            $rules['desired_subject'] = 'array';
            $rules['desired_subject.*'] = 'string|distinct';
        }

        $validatedData = $request->validate($rules);

        // Add HTML purification for all text inputs
        $config = HTMLPurifier_Config::createDefault();
        $purifier = new HTMLPurifier($config);
        
        foreach ($validatedData as $key => $value) {
            if (is_string($value)) {
                $validatedData[$key] = $purifier->purify($value);
            }
        }

    // Create application record
        $application = new Application();
        $application->form_id = $form->id;
        // Attempt to gracefully map legacy columns if present in validated data; else fallback placeholders
        $application->name = $validatedData['name'] ?? ($validatedData['applicant_name'] ?? 'Unnamed');
        $application->email = $validatedData['email'] ?? 'missing@example.com';
        $application->phone = $validatedData['phone'] ?? ($validatedData['mobile'] ?? 'N/A');
        // Compose address if atomic pieces exist
        if(isset($validatedData['division']) || isset($validatedData['district']) || isset($validatedData['upazila']) || isset($validatedData['detailed_address'])) {
            $application->address = collect([
                $validatedData['division'] ?? null,
                $validatedData['district'] ?? null,
                $validatedData['upazila'] ?? null,
                $validatedData['detailed_address'] ?? null,
            ])->filter()->join(', ');
        } else {
            $application->address = $validatedData['address'] ?? 'N/A';
        }
            // Provide safe fallbacks for legacy mandatory columns not represented in dynamic form fields
    $application->date_of_birth = now()->subYears(10)->format('Y-m-d');
            $application->occupation = $request->input('occupation', 'N/A');
            $application->motivation = $request->input('motivation', 'N/A');
            // Application ID strategy: if advanced settings define prefix + idRange, allocate the next sequential ID.
            $application->application_id = 'APP-'.now()->format('YmdHis').'-'.rand(100,999); // default fallback
            $prefix = $settings['appIdPrefix'] ?? null;
            $range = $settings['idRange'] ?? [];
            $start = isset($range['start']) && is_numeric($range['start']) ? (int)$range['start'] : null;
            $end   = isset($range['end']) && is_numeric($range['end']) ? (int)$range['end'] : null;
            if ($prefix && $start !== null && $end !== null && $end >= $start) {
                // Find current max within range for this form/prefix. NOTE: This is a simple implementation and is not concurrency-safe under heavy parallel load.
                $latest = Application::where('form_id', $form->id)
                    ->where('application_id', 'like', $prefix.'%')
                    ->orderBy('application_id', 'desc')
                    ->value('application_id');
                $next = $start;
                if ($latest) {
                    // Extract trailing integer sequence
                    if (preg_match('/'.preg_quote($prefix,'/').'(\d+)$/', $latest, $m)) {
                        $candidate = (int)$m[1] + 1;
                        if ($candidate <= $end) {
                            $next = $candidate;
                        } else {
                            // Exhausted range; keep fallback application_id (or could throw)
                            $next = null;
                        }
                    }
                }
                if ($next !== null) {
                    $application->application_id = $prefix . str_pad((string)$next, strlen((string)$end), '0', STR_PAD_LEFT);
                }
            }
        $payload = $request->except(['_token', 'name', 'email', 'phone', 'address']);
        // Normalize desired_subject to array of codes if multi-select was used
        if(isset($payload['desired_subject']) && !is_array($payload['desired_subject'])) {
            $payload['desired_subject'] = [$payload['desired_subject']];
        }
        $application->data = $payload;
        // Optionally store a joined version into 'subject' column for quick filtering
        if(isset($payload['desired_subject']) && is_array($payload['desired_subject'])) {
            $application->subject = implode(',', $payload['desired_subject']);
        }
        // Pricing / total fee computation (Step 2 feature flag)
        $pricingEnabled = Config::get('payment.enabled');
        // Per-form override: if settings.paymentRequired is explicitly false, disable pricing requirement for this submission
        if (array_key_exists('paymentRequired', $settings) && !$settings['paymentRequired']) {
            $pricingEnabled = false;
        }
        $subjectCodes = isset($payload['desired_subject']) && is_array($payload['desired_subject']) ? $payload['desired_subject'] : [];
        $totalFee = 0;
        $breakdown = [];
        if($pricingEnabled && count($subjectCodes)) {
            $pricing = app(PricingService::class)->calculate($subjectCodes, $form);
            $totalFee = $pricing['total'];
            $breakdown = $pricing['breakdown'];
        } elseif($pricingEnabled && isset($settings['paymentAmount']) && is_numeric($settings['paymentAmount'])) {
            // If no subjects selected but a fixed payment amount is set, use that
            $totalFee = (float) $settings['paymentAmount'];
        }
        $application->total_fee = $totalFee;
        // Initial payment_status logic: if fee > 0 and feature enabled -> pending_unpaid else paid (legacy immediate style?) choose pending_unpaid
        if($pricingEnabled && $totalFee > 0) {
            $application->payment_status = 'pending_unpaid';
            $application->payment_due_at = now()->addHours(Config::get('payment.unpaid_expiry_hours',24));
        } else {
            // For zero fee or disabled feature treat as already settled logically
            $application->payment_status = 'paid';
            $application->paid_at = now();
            // Automatically set status to reviewed when payment is paid
            $application->status = 'reviewed';
        }
        $application->save();
        // If pricing feature enabled and fee > 0 route to decision screen instead of generic success
        if($pricingEnabled && $totalFee > 0) {
            session(['recent_application_id' => $application->id]);
            session(['recent_fee_breakdown' => $breakdown]);
            return redirect()->route('forms.payment.decision', $application);
        }
        return redirect()->back()->with('success', 'আপনার আবেদনটি সফলভাবে জমা হয়েছে!');
    }

    // Removed custom CSRF validation method
    // Laravel's built-in CSRF middleware is sufficient
}