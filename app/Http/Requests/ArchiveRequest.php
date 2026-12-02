<?php

namespace App\Http\Requests;

use App\Models\Archive;
use App\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ArchiveRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Dicek sebelum validasi: edit hanya superadmin; menambah arsip baru boleh untuk semua akun yang login
        $archive = $this->route('archive');

        return $archive instanceof Archive
            ? Gate::allows('update', $archive)
            : true;
    }

    public function rules(): array
    {
        $isStore = $this->isMethod('POST');

        return [
            // Superadmin wajib memilih divisi saat membuat arsip
            'division_id' => [
                Rule::requiredIf($isStore && $this->user()->isSuperadmin()),
                'nullable', 'integer', 'exists:divisions,id',
            ],
            'folder_id' => ['required', 'integer', 'exists:folders,id'],

            // Pegawai harus berasal dari daftar pegawai pada divisi tujuan arsip
            'employee_id' => [
                'required', 'integer',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $divisionId = $this->divisiTujuan();
                    if ($divisionId === null) {
                        return; // kesalahan "divisi wajib dipilih" sudah ditampilkan
                    }

                    $sesuai = Employee::withoutGlobalScopes()
                        ->whereKey($value)
                        ->where('division_id', $divisionId)
                        ->exists();

                    if (! $sesuai) {
                        $fail('Pegawai tidak terdaftar pada divisi ini.');
                    }
                },
            ],
            'nama_dokumen' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:1000'],

            // Upload multi-file: wajib saat tambah, opsional saat edit
            'files' => [$isStore ? 'required' : 'nullable', 'array', 'max:20'],
            'files.*' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:3072'], // 3 MB
            'judul' => ['nullable', 'array'],
            'judul.*' => ['nullable', 'string', 'max:255'],

            // Khusus edit: judul file lama & file yang dihapus
            'judul_lama' => ['nullable', 'array'],
            'judul_lama.*' => ['required', 'string', 'max:255'],
            'hapus' => ['nullable', 'array'],
            'hapus.*' => ['integer'],
        ];
    }

    /** Divisi tempat arsip akan disimpan (null jika superadmin belum memilih). */
    private function divisiTujuan(): ?int
    {
        $archive = $this->route('archive');
        if ($archive instanceof Archive) {
            return $archive->division_id; // edit: divisi arsip tidak berubah
        }

        $user = $this->user();

        return $user->isSuperadmin()
            ? ($this->integer('division_id') ?: null)
            : $user->division_id;
    }

    public function messages(): array
    {
        return [
            'employee_id.required' => 'Pilih pegawai.',
            'files.required' => 'Pilih minimal satu file PDF.',
            'files.max' => 'Maksimal 20 file sekali unggah.',
            'files.*.required' => 'Setiap baris harus memiliki file PDF.',
            'files.*.mimes' => 'File harus berformat PDF.',
            'files.*.mimetypes' => 'File harus berformat PDF.',
            'files.*.max' => 'Ukuran tiap file maksimal 3 MB.',
            'files.*.uploaded' => 'File gagal diunggah. Pastikan ukurannya maksimal 3 MB.',
            'judul_lama.*.required' => 'Judul file tidak boleh kosong.',
        ];
    }

    public function attributes(): array
    {
        return [
            'division_id' => 'divisi',
            'folder_id' => 'folder',
            'employee_id' => 'pegawai',
            'nama_dokumen' => 'nama dokumen',
        ];
    }
}
