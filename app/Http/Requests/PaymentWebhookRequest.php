<?php

namespace App\Http\Requests;

use App\Models\WebhookLog;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentWebhookRequest extends FormRequest
{
    /** Keaslian pengirim sudah dicek oleh middleware VerifyWebhookSignature. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'event_id' => ['required', 'string', 'max:100'],
            'kode_transaksi' => ['required', 'string', 'max:30'],
            'status' => ['required', Rule::in(['paid', 'failed', 'expired'])],
            'amount' => ['required', 'integer', 'min:0'],
            'payment_ref' => ['required', 'string', 'max:100'],
            'paid_at' => ['nullable', 'date'],
        ];
    }

    /** Payload yang salah format tetap dicatat sebelum dibalas 422. */
    protected function failedValidation(Validator $validator): void
    {
        WebhookLog::catat($this, 422, 'Payload tidak valid: '.$validator->errors()->first());

        parent::failedValidation($validator);
    }
}
