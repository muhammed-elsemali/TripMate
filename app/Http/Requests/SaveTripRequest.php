<?php

namespace App\Http\Requests;

/**
 * "Save trip": the same fields as the plan (from, mood, time, pref, start, exclude),
 * sent as hidden inputs of the Save form on /plan/result.
 */
class SaveTripRequest extends PlanTripRequest
{
    /** On errors (should not happen with the hidden inputs), go back to the plan form. */
    protected $redirectRoute = 'plan.create';
}
