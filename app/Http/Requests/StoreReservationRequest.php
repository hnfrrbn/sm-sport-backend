<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class StoreReservationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalize input before validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('customer_name') && is_string($this->customer_name)) {
            $this->merge([
                'customer_name' => ucwords(strtolower(trim($this->customer_name))),
            ]);
        }

        if ($this->has('customer_phone') && is_string($this->customer_phone)) {
            $phone = preg_replace('/[\s\-\(\)\.]+/', '', trim($this->customer_phone));
            if (str_starts_with($phone, '+62')) {
                $phone = '0' . substr($phone, 3);
            } elseif (str_starts_with($phone, '62')) {
                $phone = '0' . substr($phone, 2);
            }
            $this->merge([
                'customer_phone' => $phone,
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $todayWib = Carbon::now('Asia/Jakarta')->toDateString();

        return [
            'field_id' => ['required', 'exists:fields,id'],
            'reservation_date' => ['required', 'date', 'after_or_equal:' . $todayWib],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'customer_name' => ['required', 'string', 'min:3', 'max:100'],
            'customer_phone' => [
                'required',
                'string',
                'regex:/^08[0-9]{8,12}$/',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $invalidDummies = [
                        '01234567890',
                        '08123456789',
                        '081234567890',
                        '08987654321',
                        '089876543210',
                    ];
                    if (in_array($value, $invalidDummies, true) || preg_match('/^08(\d)\1{6,}$/', $value)) {
                        $fail('Nomor WhatsApp tidak valid. Gunakan nomor WhatsApp Indonesia aktif yang benar.');
                    }
                },
            ],
            'payment_method' => ['nullable', 'string', 'in:whatsapp,transfer,qris'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'field_id.required' => 'Lapangan harus dipilih.',
            'field_id.exists' => 'Lapangan tidak ditemukan.',
            'reservation_date.required' => 'Tanggal bermain harus diisi.',
            'reservation_date.after_or_equal' => 'Tanggal bermain minimal hari ini.',
            'start_time.required' => 'Jam mulai bermain harus dipilih.',
            'end_time.required' => 'Jam selesai bermain harus dipilih.',
            'end_time.after' => 'Jam selesai harus lebih besar dari jam mulai.',
            'customer_name.required' => 'Nama pemesan wajib diisi.',
            'customer_name.min' => 'Nama pemesan minimal 3 karakter.',
            'customer_phone.required' => 'Nomor WhatsApp aktif wajib diisi.',
            'customer_phone.regex' => 'Nomor WhatsApp harus berformat nomor Indonesia yang valid (diawali 08, 10–14 digit angka).',
        ];
    }
}
