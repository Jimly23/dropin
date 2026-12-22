<?php

namespace App\Http\Requests;

use App\Models\Transfer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'burn_after_read' => $this->boolean('burn_after_read'),
            'max_downloads' => $this->filled('max_downloads') ? $this->input('max_downloads') : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['text', 'file'])],
            'expires_in' => ['required', 'integer', Rule::in(Transfer::ALLOWED_EXPIRY_MINUTES)],
            'burn_after_read' => ['nullable', 'boolean'],
            'max_downloads' => ['nullable', 'integer', 'min:1', 'max:100'],
            'text_content' => [
                'required_if:type,text',
                'nullable',
                'string',
                'max:'.Transfer::MAX_TEXT_LENGTH,
            ],
            'file' => [
                'required_if:type,file',
                'nullable',
                'file',
                'max:'.Transfer::MAX_FILE_KB,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Pilih jenis transfer (Teks atau File).',
            'type.in' => 'Jenis transfer tidak valid.',
            'expires_in.required' => 'Pilih masa berlaku transfer.',
            'expires_in.in' => 'Masa berlaku harus 15, 60, 360, atau 1440 menit.',
            'max_downloads.integer' => 'Batas unduhan harus berupa angka.',
            'max_downloads.min' => 'Batas unduhan minimal 1.',
            'max_downloads.max' => 'Batas unduhan maksimal 100.',
            'text_content.required_if' => 'Teks tidak boleh kosong saat mode Teks dipilih.',
            'text_content.max' => 'Teks maksimal 50.000 karakter.',
            'file.required_if' => 'Pilih file terlebih dahulu saat mode File dipilih.',
            'file.file' => 'Berkas unggahan tidak valid.',
            'file.max' => 'Ukuran file maksimal 20 MB.',
        ];
    }
}
