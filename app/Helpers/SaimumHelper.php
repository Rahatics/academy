<?php

if (!function_exists('organization_info')) {
    /**
     * Get organization information from config
     *
     * @param string|null $key
     * @return mixed
     */
    function organization_info($key = null)
    {
        if ($key) {
            return config('saimum.organization.' . $key);
        }
        
        return config('saimum.organization');
    }
}

if (!function_exists('application_status_options')) {
    /**
     * Get application status options
     *
     * @return array
     */
    function application_status_options()
    {
        return config('saimum.application.status_options');
    }
}

if (!function_exists('application_status_label')) {
    /**
     * Get application status label
     *
     * @param string $status
     * @return string
     */
    function application_status_label($status)
    {
        $options = application_status_options();
        return $options[$status] ?? ucfirst($status);
    }
}

if (!function_exists('convert_number_to_words')) {
    /**
     * Convert number to Bengali words
     *
     * @param float $number
     * @return string
     */
    function convert_number_to_words($number) {
        $bangla_digits = [
            '০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'
        ];
        
        $bangla_words = [
            '', 'এক', 'দুই', 'তিন', 'চার', 'পাঁচ', 'ছয়', 'সাত', 'আট', 'নয়',
            'দশ', 'এগারো', 'বারো', 'তেরো', 'চৌদ্দ', 'পনেরো', 'ষোল', 'সতেরো', 'আঠারো', 'ঊনিশ',
            'বিশ', 'একুশ', 'বাইশ', 'তেইশ', 'চব্বিশ', 'পঁচিশ', 'ছাব্বিশ', 'সাতাশ', 'আঠাশ', 'ঊনত্রিশ',
            'ত্রিশ', 'একত্রিশ', 'বত্রিশ', 'তেত্রিশ', 'চৌত্রিশ', 'পঁয়ত্রিশ', 'ছত্রিশ', 'সাঁইত্রিশ', 'আটত্রিশ', 'ঊনচল্লিশ',
            'চল্লিশ', 'একচল্লিশ', 'বিয়াল্লিশ', 'তেতাল্লিশ', 'চুয়াল্লিশ', 'পঁয়তাল্লিশ', 'ছেচল্লিশ', 'সাতচল্লিশ', 'আটচল্লিশ', 'ঊনপঞ্চাশ',
            'পঞ্চাশ', 'একান্ন', 'বাহান্ন', 'তিপ্পান্ন', 'চুয়ান্ন', 'পঞ্চান্ন', 'ছাপ্পান্ন', 'সাতান্ন', 'আটান্ন', 'ঊনষাট',
            'ষাট', 'একষট্টি', 'বাষট্টি', 'তেষট্টি', 'চৌষট্টি', 'পঁয়ষট্টি', 'ছেষট্টি', 'সাতষট্টি', 'আটষট্টি', 'ঊনসত্তর',
            'সত্তর', 'একাত্তর', 'বাহাত্তর', 'তিয়াত্তর', 'চুয়াত্তর', 'পঁচাত্তর', 'ছিয়াত্তর', 'সাতাত্তর', 'আটাত্তর', 'ঊনআশি',
            'আশি', 'একাশি', 'বিরাশি', 'তিরাশি', 'চুরাশি', 'পঁচাশি', 'ছিয়াশি', 'সাতাশি', 'আটাশি', 'ঊননব্বই',
            'নব্বই', 'একানব্বই', 'বিরানব্বই', 'তিরানব্বই', 'চুরানব্বই', 'পঁচানব্বই', 'ছিয়ানব্বই', 'সাতানব্বই', 'আটানব্বই', 'নিরানব্বই'
        ];
        
        $integer_part = (int)$number;
        $decimal_part = round(($number - $integer_part) * 100);
        
        if ($integer_part == 0) {
            $result = "শূন্য";
        } else if ($integer_part < 100) {
            $result = $bangla_words[$integer_part];
        } else {
            $result = convert_large_number_to_words($integer_part, $bangla_words);
        }
        
        if ($decimal_part > 0) {
            $decimal_words = "";
            if ($decimal_part < 100) {
                $decimal_words = $bangla_words[$decimal_part];
            }
            $result .= " দশমিক " . $decimal_words;
        }
        
        return $result;
    }
}

if (!function_exists('convert_large_number_to_words')) {
    /**
     * Convert large numbers to Bengali words
     *
     * @param int $number
     * @param array $bangla_words
     * @return string
     */
    function convert_large_number_to_words($number, $bangla_words) {
        $units = ["", "শত", "হাজার", "লক্ষ", "কোটি"];
        $result = "";
        
        // Handle crore (10 million)
        if ($number >= 10000000) {
            $crore = (int)($number / 10000000);
            $result .= convert_number_to_words($crore) . " কোটি ";
            $number %= 10000000;
        }
        
        // Handle lakh (100 thousand)
        if ($number >= 100000) {
            $lakh = (int)($number / 100000);
            $result .= convert_number_to_words($lakh) . " লক্ষ ";
            $number %= 100000;
        }
        
        // Handle thousand
        if ($number >= 1000) {
            $thousand = (int)($number / 1000);
            $result .= convert_number_to_words($thousand) . " হাজার ";
            $number %= 1000;
        }
        
        // Handle hundred
        if ($number >= 100) {
            $hundred = (int)($number / 100);
            $result .= $bangla_words[$hundred] . " শত ";
            $number %= 100;
        }
        
        // Handle remaining tens and units
        if ($number > 0) {
            $result .= $bangla_words[$number];
        }
        
        return trim($result);
    }
}