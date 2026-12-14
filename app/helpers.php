<?php

if (! function_exists('money')) {
    function money($amount): string
    {
        return $amount === null ? '' : config('shop.currency').number_format((float) $amount, 2);
    }
}
