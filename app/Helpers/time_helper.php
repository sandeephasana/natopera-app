<?php

if (!function_exists('convert_decimal_to_time')) {
    /**
     * Convert decimal hours to Hh Mm format
     * 
     * @param float|int $decimal_hours
     * @return string
     */
    function convert_decimal_to_time($decimal_hours)
    {
        if ($decimal_hours <= 0) {
            return '0h 0m';
        }

        $hours = floor($decimal_hours);
        $minutes = round(($decimal_hours - $hours) * 60);

        // Handle rounding edge case (e.g. 0.999 -> 60 mins -> add to hour)
        if ($minutes == 60) {
            $hours += 1;
            $minutes = 0;
        }

        return sprintf('%dh %02dm', $hours, $minutes);
    }
}
