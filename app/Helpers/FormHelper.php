<?php

if (!function_exists('format_field_name')) {
    /**
     * Format field name to Bengali label
     *
     * @param string $fieldName
     * @return string
     */
    function format_field_name($fieldName) {
        $fieldLabels = [
            'student_photo' => 'ছবি',
            'student_name_bengali' => 'শিক্ষার্থীর নাম (বাংলায়)',
            'student_name_english' => 'শিক্ষার্থীর নাম (ইংরেজিতে)',
            'father_name_bengali' => 'পিতার নাম (বাংলায়)',
            'father_name_english' => 'পিতার নাম (ইংরেজিতে)',
            'father_occupation' => 'পিতার পেশা',
            'father_mobile_number' => 'পিতার মোবাইল নম্বর',
            'mother_name_bengali' => 'মাতার নাম (বাংলায়)',
            'mother_name_english' => 'মাতার নাম (ইংরেজিতে)',
            'mother_occupation' => 'মাতার পেশা',
            'mother_mobile_number' => 'মাতার মোবাইল নম্বর',
            'nid_or_birth_certificate_no' => 'জাতীয় পরিচয়পত্র / জন্ম নিবন্ধন নম্বর',
            'date_of_birth' => 'জন্ম তারিখ',
            'religion' => 'ধর্ম',
            'gender' => 'লিঙ্গ',
            'nationality' => 'জাতীয়তা',
            'blood_group' => 'রক্তের গ্রুপ',
            'present_address_village' => 'বর্তমান ঠিকানা - গ্রাম/মহল্লা',
            'present_address_holding_no' => 'বর্তমান ঠিকানা - বাসা/হোল্ডিং নং',
            'present_address_road_no' => 'বর্তমান ঠিকানা - সড়ক নং',
            'present_address_post_office' => 'বর্তমান ঠিকানা - ডাকঘর',
            'present_address_upazila' => 'বর্তমান ঠিকানা - উপজেলা',
            'present_address_district' => 'বর্তমান ঠিকানা - জেলা',
            'is_permanent_address_same_as_present' => 'বর্তমান ও স্থায়ী ঠিকানা একই',
            'permanent_address_village' => 'স্থায়ী ঠিকানা - গ্রাম/মহল্লা',
            'permanent_address_holding_no' => 'স্থায়ী ঠিকানা - বাসা/হোল্ডিং নং',
            'permanent_address_road_no' => 'স্থায়ী ঠিকানা - সড়ক নং',
            'permanent_address_post_office' => 'স্থায়ী ঠিকানা - ডাকঘর',
            'permanent_address_upazila' => 'স্থায়ী ঠিকানা - উপজেলা',
            'permanent_address_district' => 'স্থায়ী ঠিকানা - জেলা',
            'workshop_passing_date' => 'কর্মশালায় উত্তীর্ণের তারিখ',
            'workshop_passing_subject' => 'কর্মশালায় উত্তীর্ণের বিষয়',
            'workshop_registration_no' => 'কর্মশালার রেজিস্ট্রেশন নম্বর',
            'desired_subject' => 'ভর্তিচ্ছু বিষয়',
            'last_educational_institute' => 'শিক্ষা প্রতিষ্ঠানের নাম',
            'last_class_or_year' => 'শ্রেণি/বর্ষ',
            'last_board_roll_or_id' => 'বোর্ড রোল / আইডি নং',
            'last_department_or_subject' => 'বিভাগ/বিষয়',
            'student_mobile_number' => 'মোবাইল নম্বর (শিক্ষার্থীর)',
            'guardian_mobile_number' => 'মোবাইল নম্বর (অভিভাবকের)',
            'email_address' => 'ই-মেইল ঠিকানা',
            'facebook_id' => 'ফেসবুক আইডি',
            // Additional field mappings
            'student_id' => 'শিক্ষার্থী আইডি',
            'ssc_roll' => 'এসএসসি রোল',
            'ssc_registration' => 'এসএসসি রেজিস্ট্রেশন',
            'ssc_board' => 'এসএসসি বোর্ড',
            'ssc_passing_year' => 'এসএসসি পাশের সন',
            'ssc_gpa' => 'এসএসসি জিপিএ',
            'hsc_roll' => 'এইচএসসি রোল',
            'hsc_registration' => 'এইচএসসি রেজিস্ট্রেশন',
            'hsc_board' => 'এইচএসসি বোর্ড',
            'hsc_passing_year' => 'এইচএসসি পাশের সন',
            'hsc_gpa' => 'এইচএসসি জিপিএ',
            'previous_institute' => 'পূর্বের প্রতিষ্ঠান',
            'guardian_name' => 'অভিভাবকের নাম',
            'guardian_relation' => 'অভিভাবকের সম্পর্ক',
            'guardian_occupation' => 'অভিভাবকের পেশা',
            'guardian_nid' => 'অভিভাবকের জাতীয় পরিচয়পত্র',
            'annual_income' => 'বার্ষিক আয়',
            'special_needs' => 'বিশেষ চাহিদা',
            'extracurricular_activities' => 'বহিরাদায়ী কার্যক্রম',
            'reference_name' => 'রেফারেন্সের নাম',
            'reference_contact' => 'রেফারেন্সের যোগাযোগ',
            'reference_designation' => 'রেফারেন্সের পদবী',
            'emergency_contact_name' => 'জরুরী যোগাযোগের নাম',
            'emergency_contact_relation' => 'জরুরী যোগাযোগের সম্পর্ক',
            'emergency_contact_number' => 'জরুরী যোগাযোগের নম্বর',
        ];
        
        return $fieldLabels[$fieldName] ?? ucfirst(str_replace('_', ' ', $fieldName));
    }
}

if (!function_exists('format_subjects_display')) {
    /**
     * Format subjects for display with names only (not codes)
     *
     * @param string $subjectCodes
     * @param array $subjectMap
     * @return string
     */
    function format_subjects_display($subjectCodes, $subjectMap = []) {
        if (empty($subjectCodes)) {
            return '<span class="text-muted">N/A</span>';
        }
        
        $codes = explode(',', $subjectCodes);
        $badges = [];
        
        foreach ($codes as $code) {
            $trimmedCode = trim($code);
            if (isset($subjectMap[$trimmedCode])) {
                // Display only subject name
                $badges[] = '<span class="badge bg-primary-subtle text-primary-emphasis me-1 mb-1">' . e($subjectMap[$trimmedCode]) . '</span>';
            } else {
                // Display code if name not found
                $badges[] = '<span class="badge bg-secondary-subtle text-secondary-emphasis me-1 mb-1">' . e($trimmedCode) . '</span>';
            }
        }
        
        return '<div>' . implode('', $badges) . '</div>';
    }
}

if (!function_exists('group_admission_fields')) {
    /**
     * Group admission form fields by sections for better organization
     *
     * @param array $data
     * @return array
     */
    function group_admission_fields($data) {
        if (!is_array($data)) {
            return [];
        }
        
        // Define field groups
        $groups = [
            'personal_info' => [
                'label' => 'ব্যক্তিগত তথ্য',
                'fields' => [
                    'student_name_bengali', 'student_name_english', 
                    'father_name_bengali', 'father_name_english', 'father_occupation', 'father_mobile_number',
                    'mother_name_bengali', 'mother_name_english', 'mother_occupation', 'mother_mobile_number',
                    'nid_or_birth_certificate_no', 'date_of_birth', 'religion', 'gender', 'nationality', 'blood_group'
                ]
            ],
            'address_info' => [
                'label' => 'ঠিকানা',
                'fields' => [
                    'present_address_village', 'present_address_holding_no', 'present_address_road_no',
                    'present_address_post_office', 'present_address_upazila', 'present_address_district',
                    'is_permanent_address_same_as_present',
                    'permanent_address_village', 'permanent_address_holding_no', 'permanent_address_road_no',
                    'permanent_address_post_office', 'permanent_address_upazila', 'permanent_address_district'
                ]
            ],
            'workshop_info' => [
                'label' => 'কর্মশালা ও ভর্তি তথ্য',
                'fields' => [
                    'workshop_passing_date', 'workshop_passing_subject', 'workshop_registration_no', 'desired_subject'
                ]
            ],
            'education_info' => [
                'label' => 'সর্বশেষ শিক্ষাগত যোগ্যতা',
                'fields' => [
                    'last_educational_institute', 'last_class_or_year', 'last_board_roll_or_id', 'last_department_or_subject'
                ]
            ],
            'contact_info' => [
                'label' => 'যোগাযোগের তথ্য',
                'fields' => [
                    'student_mobile_number', 'guardian_mobile_number', 'email_address', 'facebook_id'
                ]
            ]
        ];
        
        $groupedData = [];
        
        // Initialize groups
        foreach ($groups as $key => $group) {
            $groupedData[$key] = [
                'label' => $group['label'],
                'fields' => []
            ];
        }
        
        // Assign fields to groups
        foreach ($data as $fieldKey => $fieldValue) {
            // Skip null, empty strings, and empty arrays
            if (is_null($fieldValue) || $fieldValue === '' || (is_array($fieldValue) && empty($fieldValue))) {
                continue;
            }
            
            $assigned = false;
            foreach ($groups as $groupKey => $group) {
                if (in_array($fieldKey, $group['fields'])) {
                    $groupedData[$groupKey]['fields'][$fieldKey] = $fieldValue;
                    $assigned = true;
                    break;
                }
            }
            
            // If not assigned to any group, put in 'other' group
            if (!$assigned) {
                if (!isset($groupedData['other'])) {
                    $groupedData['other'] = [
                        'label' => 'অন্যান্য তথ্য',
                        'fields' => []
                    ];
                }
                $groupedData['other']['fields'][$fieldKey] = $fieldValue;
            }
        }
        
        // Remove empty groups
        foreach ($groupedData as $key => $group) {
            if (empty($group['fields'])) {
                unset($groupedData[$key]);
            }
        }
        
        return $groupedData;
    }
}

if (!function_exists('format_field_value')) {
    /**
     * Format field value for display
     *
     * @param mixed $value
     * @return string
     */
    function format_field_value($value) {
        // Handle null or empty values
        if (is_null($value) || $value === '') {
            return '<span class="text-muted">N/A</span>';
        }
        
        // Handle empty arrays
        if (is_array($value) && empty($value)) {
            return '<span class="text-muted">N/A</span>';
        }
        
        if (is_array($value)) {
            $displayValues = [];
            foreach($value as $item) {
                // Skip empty items in array
                if ($item !== null && $item !== '') {
                    $displayValues[] = '<span class="badge bg-primary-subtle text-primary-emphasis me-1 mb-1">' . e($item) . '</span>';
                }
            }
            // If all items were empty, show N/A
            if (empty($displayValues)) {
                return '<span class="text-muted">N/A</span>';
            }
            return '<div class="d-flex flex-wrap">' . implode('', $displayValues) . '</div>';
        }
        
        // Format dates
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $value)) {
            try {
                $date = \Carbon\Carbon::parse($value);
                return $date->format('d/m/Y');
            } catch (\Exception $e) {
                // If parsing fails, return as is
            }
        }
        
        // For boolean values
        if (is_bool($value)) {
            return $value ? '<span class="badge bg-success-subtle text-success-emphasis">হ্যাঁ</span>' : '<span class="badge bg-danger-subtle text-danger-emphasis">না</span>';
        }
        
        return e($value);
    }
}