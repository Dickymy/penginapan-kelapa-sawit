<?php

namespace App\Http\Requests\Member;

class CalculateBookingChangeRequest extends StoreBookingChangeRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['type'], $rules['notes']);

        return $rules;
    }
}
