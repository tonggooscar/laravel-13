<?php

namespace App\Http\Requests;

use App\Models\Voucher;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreVoucherOrderRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'voucher_category_id' => ['required', 'integer', 'exists:voucher_categories,id'],
            'voucher_id' => ['required', 'integer', 'exists:vouchers,id'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
        ];
    }

    /**
     * Get custom error messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'voucher_category_id.required' => 'Silakan pilih kategori voucher terlebih dahulu.',
            'voucher_category_id.exists' => 'Kategori voucher yang dipilih tidak ditemukan.',
            'voucher_id.required' => 'Silakan pilih item voucher yang ingin dibeli.',
            'voucher_id.exists' => 'Item voucher yang dipilih tidak ditemukan.',
            'email.required' => 'Alamat email wajib diisi untuk pengiriman kode voucher.',
            'email.email' => 'Format alamat email tidak valid. Contoh: nama@email.com.',
        ];
    }

    /**
     * Configure the validator instance to verify voucher ownership and active status.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->hasAny(['voucher_category_id', 'voucher_id'])) {
                return;
            }

            $voucher = Voucher::query()
                ->whereKey($this->integer('voucher_id'))
                ->where('voucher_category_id', $this->integer('voucher_category_id'))
                ->where('status', 'Active')
                ->first();

            if ($voucher === null) {
                $validator->errors()->add(
                    'voucher_id',
                    'Item voucher yang dipilih tidak tersedia atau tidak sesuai kategori.'
                );
            }
        });
    }
}
