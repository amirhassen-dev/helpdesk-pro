<?php

namespace App\Http\Requests\Quotations;

use App\Http\Requests\BaseApiFormRequest;
use App\Models\Ticket;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreQuotationRequest extends BaseApiFormRequest
{
    public function authorize(): bool
    {
        $ticket = Ticket::find($this->route('id'));
        if (! $ticket) {
            return true;
        }

        return $this->user()?->can('manageTechnicalWork', $ticket) ?? false;
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $items = $this->input('items');
        if (is_array($items)) {
            $sanitizedItems = [];
            foreach ($items as $index => $item) {
                if (is_array($item)) {
                    if (array_key_exists('description', $item) && is_string($item['description'])) {
                        $item['description'] = $this->sanitizeSingleLine($item['description']);
                    }
                    $sanitizedItems[$index] = $item;
                } else {
                    $sanitizedItems[$index] = $item;
                }
            }
            $this->merge(['items' => $sanitizedItems]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.item_type' => ['nullable', Rule::in(['service', 'labor', 'transport', 'parts', 'other'])],
            'items.*.description' => ['required', 'string', 'min:2', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'min:1', 'max:1000'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'valid_until' => ['required', 'date', 'after_or_equal:today'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $discount = $this->input('discount');
                if ($discount === null || ! is_numeric($discount)) {
                    return;
                }

                $items = $this->input('items');
                if (! is_array($items)) {
                    return;
                }

                $subtotal = 0.0;
                foreach ($items as $item) {
                    if (! is_array($item)) {
                        continue;
                    }
                    $qty = is_numeric($item['quantity'] ?? null) ? (float) $item['quantity'] : 0.0;
                    $unit = is_numeric($item['unit_price'] ?? null) ? (float) $item['unit_price'] : 0.0;
                    if ($qty > 0 && $unit >= 0) {
                        $subtotal += round($qty * $unit, 2);
                    }
                }

                if ((float) $discount > round($subtotal, 2)) {
                    $validator->errors()->add(
                        'discount',
                        'Discount cannot exceed the calculated quotation subtotal.'
                    );
                }
            },
        ];
    }
}
