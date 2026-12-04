<?php

namespace App\Http\Requests;

use App\Models\Pengaturan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PengeluaranRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'kategori_pengeluaran_id' => ['required', 'integer', Rule::exists('kategori_pengeluaran', 'id')->where('toko_id', Pengaturan::idAktif())],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'foto_nota' => ['nullable', 'image', 'max:2048'],
        ];
    }

    public function attributes(): array
    {
        return ['kategori_pengeluaran_id' => 'kategori', 'foto_nota' => 'foto nota'];
    }
}
