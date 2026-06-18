<?php

namespace App\Http\Requests\Reservations;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReservationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'table_id' => 'nullable|exists:tables,id',
            'scheme_item_id' => 'required_without:table_id|exists:scheme_items,id',
            'event_id' => 'required|exists:events,id',
            'reserved_by' => 'required|string',
            'is_temporary' => 'nullable|boolean',   
        ];
    }
}
