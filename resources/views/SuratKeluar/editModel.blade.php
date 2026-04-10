{{-- form edit --}}
<div class="modal fade" id="updateModal{{ $item->id_sk }}" tabindex="-1"
    aria-labelledby="updateModalLabel{{ $item->id_sk }}" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="{{ route('SuratKeluar.update', $item->id_sk) }}" method="POST" enctype="multipart/form-data"
                data-loading-text="Menyimpan perubahan surat keluar...">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title" id="updateModalLabel{{ $item->id_sk }}">Edit Surat Keluar</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="nomor_surat" class="form-label">Nomor Surat</label>
                        <input type="text" name="nomor_surat" class="form-control" value="{{ $item->nomor_surat }}">
                    </div>

                    <div class="mb-3">
                        <label for="tanggal_surat" class="form-label">Tanggal Surat</label>
                        <input type="date" name="tanggal_surat" class="form-control"
                            value="{{ $item->tanggal_surat }}">
                    </div>

                    <div class="mb-3">
                        <label for="tujuan" class="form-label">Tujuan</label>
                        <input type="text" name="tujuan" class="form-control" value="{{ $item->tujuan }}">
                    </div>

                    <div class="mb-3">
                        <label for="perihal" class="form-label">Perihal</label>
                        <input type="text" name="perihal" class="form-control" value="{{ $item->perihal }}">
                    </div>

                    @if ($item->template)
                        <div class="alert alert-info">
                            Surat ini dibuat dari template <strong>{{ $item->template->nama_template }}</strong>.
                            Ubah field di bawah ini lalu sistem akan generate ulang file surat otomatis.
                        </div>

                        <div class="row">
                            @foreach ($item->template->fields_schema ?? [] as $field)
                                @php
                                    $fieldKey = $field['key'] ?? null;
                                    $fieldType = $field['type'] ?? 'text';
                                    $fieldLabel = $field['label'] ?? ucfirst(str_replace('_', ' ', (string) $fieldKey));
                                    $fieldValue = data_get($item->template_data, $fieldKey, '');
                                @endphp

                                @if ($fieldKey)
                                    <div class="{{ $fieldType === 'textarea' ? 'col-12' : 'col-md-6' }}">
                                        <div class="mb-3">
                                            <label for="templateField{{ $item->id_sk }}{{ $fieldKey }}" class="form-label">
                                                {{ $fieldLabel }}
                                            </label>

                                            @if ($fieldType === 'textarea')
                                                <textarea id="templateField{{ $item->id_sk }}{{ $fieldKey }}" name="template_payload[{{ $fieldKey }}]"
                                                    class="form-control" rows="4" required>{{ $fieldValue }}</textarea>
                                            @else
                                                <input id="templateField{{ $item->id_sk }}{{ $fieldKey }}"
                                                    type="{{ in_array($fieldType, ['date', 'number'], true) ? $fieldType : 'text' }}"
                                                    name="template_payload[{{ $fieldKey }}]" class="form-control"
                                                    value="{{ $fieldValue }}" required>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @else
                        <div class="mb-3">
                            <label>Upload File Baru (opsional)</label>
                            <input type="file" name="file_surat" class="form-control">
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>

        </div>

    </div>
</div>

{{-- end form edit --}}
