<?php

namespace App\Services;

use App\Models\Subject;
use App\Models\Form;

class PricingService
{
    /**
     * Calculate total fee for given subject codes.
     * Returns array: ['total' => float, 'breakdown' => [code => fee, ...]]
     */
    public function calculate(array $subjectCodes, Form $form = null): array
    {
        $codes = array_filter(array_unique($subjectCodes));
        if (empty($codes)) {
            return ['total' => 0.0, 'breakdown' => []];
        }
        
        $subjects = Subject::whereIn('code', $codes)->where('is_active', true)->get(['code','fee','name']);
        $breakdown = [];
        $total = 0.0;
        
        foreach ($subjects as $sub) {
            // Check if there's a custom fee for this subject in this specific form
            $fee = $this->getSubjectFeeForForm($sub, $form);
            
            $breakdown[$sub->code] = [
                'fee' => $fee,
                'name' => $sub->name
            ];
            $total += $fee;
        }
        
        return ['total' => $total, 'breakdown' => $breakdown];
    }
    
    /**
     * Get subject fee for a specific form
     *
     * @param Subject $subject
     * @param Form|null $form
     * @return float
     */
    private function getSubjectFeeForForm(Subject $subject, Form $form = null)
    {
        // If no form is provided, use the default subject fee
        if (!$form) {
            return (float) $subject->fee;
        }
        
        // Check if there's a custom fee set for this subject in this form
        $formSubjectFees = $form->fields['subject_fees'] ?? [];
        
        if (isset($formSubjectFees[$subject->code])) {
            return (float) $formSubjectFees[$subject->code];
        }
        
        // Return default subject fee if no custom fee is set
        return (float) $subject->fee;
    }
}