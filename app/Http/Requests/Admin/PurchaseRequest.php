<?php

namespace App\Http\Requests\Admin;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PurchaseRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'supplier_id' => ['nullable', 'required_without:supplier_name', 'integer', Rule::exists('suppliers', 'id')],
            'supplier_name' => ['nullable', 'exclude_with:supplier_id', 'string', 'max:80', Rule::unique('suppliers', 'name')],
            'supplier_phone' => ['nullable', 'exclude_with:supplier_id', 'string', 'max:30'],
            'bought_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'bill_no' => ['nullable', 'string', 'max:60'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.variant_id' => ['required', 'integer', 'distinct', Rule::exists('product_variants', 'id')],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.total' => ['required', 'integer', 'min:0', 'max:10000000'],
            'other_cost' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'paid' => ['nullable', 'integer', 'min:0', function (string $attribute, mixed $value, Closure $fail) {
                if ((int) $value > $this->total()) {
                    $fail('You cannot pay more than the purchase costs, '.taka($this->total()).'.');
                }
            }],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'supplier_id.required_without' => 'Choose a supplier, or type the name of a new one.',
            'supplier_name.unique' => 'That supplier is already on the list. Choose it there.',
            'items.required' => 'Add at least one product.',
            'items.*.variant_id.distinct' => 'This size is in the list twice. Put it on one line.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['items.*.variant_id' => 'product', 'items.*.qty' => 'quantity', 'items.*.total' => 'price', 'bought_on' => 'date', 'paid' => 'amount paid'];
    }

    private function total(): int
    {
        return (int) collect((array) $this->input('items'))->sum(fn ($row) => is_array($row) && is_numeric($row['total'] ?? null) ? (int) $row['total'] : 0)
            + (is_numeric($this->input('other_cost')) ? (int) $this->input('other_cost') : 0);
    }
}
