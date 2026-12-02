@php($edit = isset($archive) && $archive->exists)

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/select2/css/select2.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/select2/css/select2-bootstrap4.min.css') }}">
@endpush

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $pesan)
                <li>{{ $pesan }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card">
    <div class="card-header"><h3 class="card-title">Data Arsip</h3></div>
    <div class="card-body">

        @if(auth()->user()->isSuperadmin() && ! $edit)
            <div class="form-group">
                <label>Divisi <span class="text-danger">*</span></label>
                <select name="division_id" id="division_id" class="form-control" required>
                    <option value="">-- Pilih divisi --</option>
                    @foreach($divisions as $divisi)
                        <option value="{{ $divisi->id }}" @selected(old('division_id', $prefillDivision ?? null) == $divisi->id)>{{ $divisi->nama }}</option>
                    @endforeach
                </select>
            </div>
        @elseif($edit)
            <div class="form-group">
                <label>Divisi</label>
                <input type="text" class="form-control" value="{{ $archive->division->nama }}" disabled>
            </div>
        @endif

        <div class="form-group">
            <label>Pegawai <span class="text-danger">*</span></label>
            <select name="employee_id" id="employee_id" class="form-control" required>
                <option value="">-- Pilih pegawai --</option>
                @foreach($employees as $pegawai)
                    <option value="{{ $pegawai->id }}" data-division="{{ $pegawai->division_id }}"
                        data-nama="{{ $pegawai->nama }}" data-nip="{{ $pegawai->nip }}"
                        @selected(old('employee_id', $archive->employee_id ?? ($prefillEmployee ?? null)) == $pegawai->id)>
                        {{ $pegawai->nama }} &mdash; {{ $pegawai->nip_format }}
                    </option>
                @endforeach
            </select>
            @if($employees->isEmpty() && ! auth()->user()->isSuperadmin())
                <small class="text-danger">
                    Belum ada pegawai di divisi Anda.
                    <a href="{{ route('employees.create') }}">Tambah pegawai dulu</a>.
                </small>
            @else
                <small class="text-muted">
                    Ketik nama atau NIP untuk mencari. Pegawai tidak ada di daftar? <a href="{{ route('employees.create') }}" target="_blank">Tambah pegawai</a>, lalu muat ulang halaman ini.
                </small>
            @endif
        </div>

        <div class="form-group">
            <label>Folder <span class="text-danger">*</span></label>
            <select name="folder_id" class="form-control" required>
                <option value="">-- Pilih folder --</option>
                @foreach($folders as $folder)
                    <option value="{{ $folder->id }}"
                        @selected(old('folder_id', $archive->folder_id ?? null) == $folder->id)>{{ $folder->nama }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label>Nama Dokumen <span class="text-danger">*</span></label>
            <input type="text" name="nama_dokumen" class="form-control" required maxlength="255"
                   placeholder="mis. Kenaikan Gaji Berkala"
                   value="{{ old('nama_dokumen', $archive->nama_dokumen ?? '') }}">
        </div>

        <div class="form-group">
            <label>Keterangan</label>
            <textarea name="keterangan" rows="2" class="form-control" maxlength="1000">{{ old('keterangan', $archive->keterangan ?? '') }}</textarea>
        </div>
    </div>
</div>

@if($edit && $archive->files->isNotEmpty())
    <div class="card">
        <div class="card-header"><h3 class="card-title">File Saat Ini</h3></div>
        <div class="card-body table-responsive p-0">
            <table class="table">
                <thead><tr><th>Judul File</th><th>Nama Asli</th><th>Ukuran</th><th class="text-center">Hapus?</th></tr></thead>
                <tbody>
                @foreach($archive->files as $file)
                    <tr>
                        <td style="min-width:220px">
                            <input type="text" name="judul_lama[{{ $file->id }}]" class="form-control form-control-sm"
                                   value="{{ old("judul_lama.{$file->id}", $file->judul_file) }}" required maxlength="255">
                        </td>
                        <td>
                            <a href="{{ route('archives.files.show', [$archive, $file]) }}" target="_blank">
                                <i class="far fa-file-pdf text-danger"></i> {{ $file->nama_asli }}
                            </a>
                        </td>
                        <td>{{ number_format($file->ukuran_kb) }} KB</td>
                        <td class="text-center">
                            <input type="checkbox" name="hapus[]" value="{{ $file->id }}"
                                @checked(in_array($file->id, old('hapus', [])))>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

<div class="card">
    <div class="card-header">
        <h3 class="card-title">{{ $edit ? 'Tambah File Baru' : 'File PDF' }}</h3>
        <div class="card-tools">
            <button type="button" id="add-row" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> Tambah Baris
            </button>
        </div>
    </div>
    <div class="card-body">
        <p class="text-muted mb-3">
            Hanya PDF, maksimal 3 MB per file. Satu baris = satu file. Beri judul tiap file,
            mis. "Kenaikan Gaji Tahun 1", "Kenaikan Gaji Tahun 2".
            @if(old('judul')) <br><strong class="text-danger">Pilih ulang file PDF-nya (browser tidak menyimpan file setelah error).</strong> @endif
        </p>
        <div id="file-rows" data-min="{{ $edit ? 0 : 1 }}"></div>
    </div>
</div>

<template id="row-template">
    <div class="form-row file-row mb-2 align-items-center">
        <div class="col-md-5 mb-1">
            <input type="text" name="judul[]" class="form-control" placeholder="Judul file (mis. Tahun 1)" maxlength="255">
        </div>
        <div class="col-md-6 mb-1">
            <input type="file" name="files[]" class="form-control-file" accept="application/pdf,.pdf" required>
        </div>
        <div class="col-md-1 mb-1 text-right">
            <button type="button" class="btn btn-outline-danger btn-sm remove-row" title="Hapus baris">
                <i class="fas fa-times"></i>
            </button>
        </div>
    </div>
</template>

<div class="mb-4">
    <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Simpan</button>
    <a href="{{ $edit ? route('archives.show', $archive) : route('archives.index') }}" class="btn btn-default">Batal</a>
</div>

@push('scripts')
<script src="{{ asset('vendor/select2/js/select2.min.js') }}"></script>
<script>
(function () {
    // ---- Kolom pegawai: bisa dicari (Select2). Bila Select2 belum terpasang, tetap dropdown biasa ----
    const divSel = document.getElementById('division_id');
    const empSel = document.getElementById('employee_id');
    const punyaSelect2 = !!(window.jQuery && jQuery.fn && jQuery.fn.select2);

    // Cocokkan nama (huruf besar/kecil diabaikan) atau NIP (angka saja, spasi/titik diabaikan)
    function cocok(params, data) {
        const kata = (params.term || '').toLowerCase().trim();
        if (kata === '') return data;
        if (typeof data.text === 'undefined') return null;

        const ds = (data.element && data.element.dataset) || {};
        const nama = (ds.nama || data.text).toLowerCase();
        const digit = kata.replace(/\D/g, '');

        if (nama.indexOf(kata) > -1) return data;
        if (digit !== '' && (ds.nip || '').indexOf(digit) > -1) return data;
        return null;
    }

    if (empSel && punyaSelect2) {
        jQuery(empSel).select2({
            theme: 'bootstrap4',
            width: '100%',
            placeholder: '-- Cari & pilih pegawai --',
            matcher: cocok,
            language: {
                noResults: () => 'Pegawai tidak ditemukan',
                searching: () => 'Mencari...',
            },
        });

        // Select2 4.1 + jQuery 3.6: pastikan kolom pencarian langsung aktif saat dibuka
        jQuery(document).on('select2:open', () => {
            const kolom = document.querySelector('.select2-container--open .select2-search__field');
            if (kolom) kolom.focus();
        });
    }

    // Superadmin: daftar pegawai mengikuti divisi yang dipilih
    if (divSel && empSel) {
        const semua = Array.from(empSel.options).slice(1).map(o => ({
            value: o.value, text: o.text.trim(), div: o.dataset.division,
            nama: o.dataset.nama, nip: o.dataset.nip,
        }));
        let pilihan = empSel.value;

        function renderPegawai() {
            empSel.innerHTML = '';
            empSel.add(new Option(divSel.value ? '-- Pilih pegawai --' : '-- Pilih divisi dulu --', ''));

            if (divSel.value) {
                semua.filter(x => x.div === divSel.value).forEach(x => {
                    const opt = new Option(x.text, x.value);
                    opt.dataset.division = x.div;
                    opt.dataset.nama = x.nama;
                    opt.dataset.nip = x.nip;
                    if (x.value === pilihan) opt.selected = true;
                    empSel.add(opt);
                });
            }

            if (punyaSelect2) jQuery(empSel).trigger('change.select2');
        }

        // jQuery dipakai agar perubahan dari Select2 ikut tertangkap
        jQuery(empSel).on('change', () => { pilihan = empSel.value; });
        jQuery(divSel).on('change', () => { pilihan = ''; renderPegawai(); });
        renderPegawai();
    }

    // ---- Baris upload file ----
    const MAX_BYTES = 3 * 1024 * 1024;
    const container = document.getElementById('file-rows');
    const tpl = document.getElementById('row-template');
    const minRows = parseInt(container.dataset.min, 10);
    const oldJudul = @json(array_values(old('judul', [])));

    function addRow(judul) {
        const node = tpl.content.cloneNode(true);
        if (judul) node.querySelector('input[name="judul[]"]').value = judul;
        container.appendChild(node);
    }

    const awal = Math.max(minRows, oldJudul.length);
    for (let i = 0; i < awal; i++) addRow(oldJudul[i] || '');

    document.getElementById('add-row').addEventListener('click', () => addRow(''));

    container.addEventListener('click', function (e) {
        const btn = e.target.closest('.remove-row');
        if (!btn) return;
        if (container.querySelectorAll('.file-row').length > minRows) {
            btn.closest('.file-row').remove();
        }
    });

    container.addEventListener('change', function (e) {
        if (e.target.type !== 'file') return;
        const input = e.target;
        const file = input.files[0];
        if (!file) return;

        if (!/\.pdf$/i.test(file.name) && file.type !== 'application/pdf') {
            alert('File harus berformat PDF.');
            input.value = '';
            return;
        }
        if (file.size > MAX_BYTES) {
            alert('Ukuran file "' + file.name + '" melebihi 3 MB.');
            input.value = '';
            return;
        }

        const judul = input.closest('.file-row').querySelector('input[name="judul[]"]');
        if (!judul.value) judul.value = file.name.replace(/\.pdf$/i, '');
    });
})();
</script>
@endpush
