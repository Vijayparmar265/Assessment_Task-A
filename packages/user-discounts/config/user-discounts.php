<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Stacking Order
    |--------------------------------------------------------------------------
    |
    | Determines the order in which discounts are applied.
    | Options: 'percentage_first', 'fixed_first', 'created_at'
    |
    */
    'stacking_order' => env('DISCOUNT_STACKING_ORDER', 'percentage_first'),

    /*
    |--------------------------------------------------------------------------
    | Maximum Percentage Cap
    |--------------------------------------------------------------------------
    |
    | The maximum total percentage discount that can be applied.
    | Set to null for no limit.
    |
    */
    'max_percentage_cap' => env('DISCOUNT_MAX_PERCENTAGE_CAP', 100),

    /*
    |--------------------------------------------------------------------------
    | Rounding Mode
    |--------------------------------------------------------------------------
    |
    | How to round the final discounted amount.
    | Options: 'up', 'down', 'half_up', 'half_down'
    |
    */
    'rounding_mode' => env('DISCOUNT_ROUNDING_MODE', 'half_up'),

    /*
    |--------------------------------------------------------------------------
    | Rounding Precision
    |--------------------------------------------------------------------------
    |
    | Number of decimal places for rounding.
    |
    */
    'rounding_precision' => env('DISCOUNT_ROUNDING_PRECISION', 2),
];
