<?php

if (!function_exists('format_price')) {
    /**
     * Format a number as a price with thousand separator.
     *
     * @param  mixed  $price
     * @return string
     */
    function format_price($price)
    {
        return number_format($price, 0, ',', '.');
    }
}