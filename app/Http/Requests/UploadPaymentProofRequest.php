<?php

namespace App\Http\Requests;

use App\Models\Reservation;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class UploadPaymentProofRequest extends FormRequest
{
    /**
     * Authorize uploading proof for either a reservation or a transaction.
     */
    public function authorize(): bool
    {
        $user = Auth::user();
        $actor = $user instanceof User ? $user : null;

        $reservation = $this->route('reservation');
        if ($reservation instanceof Reservation) {
            return $reservation->allowsActor($this, $actor);
        }

        $transaction = $this->route('transaction');
        if ($transaction instanceof Transaction) {
            return $actor !== null && ($actor->isAdmin() || $transaction->user_id === $actor->id);
        }

        return false;
    }

    /**
     * Strict validation: allow only valid raster images (JPG/JPEG/PNG/WEBP).
     */
    public function rules(): array
    {
        return [
            'payment_proof' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value instanceof UploadedFile || ! $value->isValid()) {
                        $fail('File bukti pembayaran tidak valid.');
                        return;
                    }

                    $realPath = $value->getRealPath();
                    $imageInfo = $realPath ? @getimagesize($realPath) : false;
                    $allowedTypes = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

                    if (
                        $imageInfo === false
                        || empty($imageInfo[0])
                        || empty($imageInfo[1])
                        || ! in_array($imageInfo[2], $allowedTypes, true)
                    ) {
                        $fail('File bukti pembayaran bukan gambar yang valid (wajib JPG, JPEG, PNG, atau WEBP).');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'payment_proof.required' => 'File bukti pembayaran wajib dipilih.',
            'payment_proof.image' => 'Bukti pembayaran harus berupa file gambar yang valid (JPG, JPEG, PNG, atau WEBP).',
            'payment_proof.mimes' => 'Format gambar bukti pembayaran harus JPG, JPEG, PNG, atau WEBP.',
            'payment_proof.max' => 'Ukuran file bukti pembayaran maksimal 5 MB.',
        ];
    }

    /**
     * Persist the validated image under public/uploads/payment_proofs and return the relative path.
     */
    public function storeValidatedProof(string $prefix): string
    {
        $file = $this->file('payment_proof');
        $extension = strtolower((string) ($file->guessExtension() ?: $file->getClientOriginalExtension()));
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }

        $filename = $prefix . '_' . time() . '_' . Str::random(10) . '.' . $extension;
        $targetDir = public_path('uploads/payment_proofs');
        if (! file_exists($targetDir)) {
            mkdir($targetDir, 0755, true);
        }
        $file->move($targetDir, $filename);

        return 'uploads/payment_proofs/' . $filename;
    }
}
