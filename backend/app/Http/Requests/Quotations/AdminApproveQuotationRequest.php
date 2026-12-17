<?php

namespace App\Http\Requests\Quotations;

use App\Http\Requests\BaseApiFormRequest;
use App\Models\ServiceQuotation;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AdminApproveQuotationRequest extends BaseApiFormRequest
{
    protected array $multiLineTextFields = ['note'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['approve', 'reject'])],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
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

                $quotation = ServiceQuotation::find($this->route('id'));
                if ($quotation && (float) $discount > (float) $quotation->subtotal) {
                    $validator->errors()->add(
                        'discount',
                        'Discount cannot exceed the quotation subtotal.'
                    );
                }
            },
        ];
    }
}
