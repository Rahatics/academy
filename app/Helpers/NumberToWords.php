<?php

if (!function_exists('convert_number_to_words')) {
    function convert_number_to_words($number) {
        $bangla_digits = [
            '০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'
        ];
        
        $bangla_words = [
            'শূন্য', 'এক', 'দুই', 'তিন', 'চার', 'পাঁচ', 'ছয়', 'সাত', 'আট', 'নয়',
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
        
        // Convert to integer if it's a float with no decimal part
        if (is_float($number) && intval($number) == $number) {
            $number = intval($number);
        }
        
        // Handle integer numbers
        if (is_int($number)) {
            if ($number < 0) {
                return 'ঋণাত্মক ' . convert_number_to_words(abs($number));
            }
            
            if ($number < 100) {
                return $bangla_words[$number];
            }
            
            if ($number < 1000) {
                $hundreds = intval($number / 100);
                $remainder = $number % 100;
                
                if ($remainder == 0) {
                    return $bangla_words[$hundreds] . ' শত';
                } else {
                    return $bangla_words[$hundreds] . ' শত ' . convert_number_to_words($remainder);
                }
            }
            
            if ($number < 100000) {
                $thousands = intval($number / 1000);
                $remainder = $number % 1000;
                
                if ($remainder == 0) {
                    return convert_number_to_words($thousands) . ' হাজার';
                } else {
                    return convert_number_to_words($thousands) . ' হাজার ' . convert_number_to_words($remainder);
                }
            }
            
            if ($number < 10000000) {
                $lakhs = intval($number / 100000);
                $remainder = $number % 100000;
                
                if ($remainder == 0) {
                    return convert_number_to_words($lakhs) . ' লক্ষ';
                } else {
                    return convert_number_to_words($lakhs) . ' লক্ষ ' . convert_number_to_words($remainder);
                }
            }
            
            $crores = intval($number / 10000000);
            $remainder = $number % 10000000;
            
            if ($remainder == 0) {
                return convert_number_to_words($crores) . ' কোটি';
            } else {
                return convert_number_to_words($crores) . ' কোটি ' . convert_number_to_words($remainder);
            }
        }
        
        // Handle float numbers
        if (is_float($number)) {
            $integer_part = intval($number);
            $decimal_part = round(($number - $integer_part) * 100);
            
            if ($decimal_part == 0) {
                return convert_number_to_words($integer_part);
            } else {
                return convert_number_to_words($integer_part) . ' দশমিক ' . convert_number_to_words($decimal_part);
            }
        }
        
        return '';
    }
}