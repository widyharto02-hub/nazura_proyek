@extends('admin.layout_admin')
@section('content')
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
            </div>
        </section>

        <section class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <div class="d-flex align-content-center justify-content-between">
                                    <h3 class="font-weight-bold text-lg">Rekap Hutang Supplier</h3>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-lg-2 ms-1">
                                        <fieldset class="form-group">
                                            <input type="date" class="form-control" id="filter_tanggal"
                                                name="filter_tanggal">
                                        </fieldset>
                                    </div>
                                </div>
                                <table class="table small data-table table-bordered w-100 table-striped">
                                    <thead>
                                        <tr>
                                            <th width="5%">No</th>
                                            <th width="15%">Tanggal Hutang</th>
                                            <th width="15%">Lokasi</th>
                                            <th width="25%">Deskripsi</th>
                                            <th width="15%">Nominal</th>
                                            <th width="15%">Status</th>
                                            <th width="15%" class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <div class="modal fade" id="modalForm" tabindex="-1" role="dialog" data-focus="false" aria-labelledby="modalFormLabel"
        aria-hidden="true" data-backdrop="static" data-keyboard="false">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header bg-indigo">
                    <h5 class="modal-title text-white font-weight-bold" id="modalFormLabel">Edit Hutang Supplier</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form id="formData">
                    @csrf
                    <input type="hidden" id="primary_id" name="primary_id">
                    <div class="modal-body">
                        <div class="form-group row">
                            <label for="tanggal_hutang" class="col-sm-3 col-form-label">Tanggal Hutang</label>
                            <div class="col-sm-4">
                                <input type="date" class="form-control" id="tanggal_hutang" name="tanggal_hutang">
                            </div>
                        </div>
                        <div class="form-group row">
                            <label for="id_lokasi" class="col-sm-3 col-form-label">Lokasi</label>
                            <div class="col-sm-5">
                                <select class="form-select select-lokasi" name="id_lokasi" id="id_lokasi">
                                    <option value=""></option>
                                    @foreach ($lokasiList as $item)
                                        <option value="{{ $item->id_lokasi }}">{{ $item->nama_kavling }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-group row">
                            <label for="nominal" class="col-sm-3 col-form-label">Nominal</label>
                            <div class="col-sm-5">
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text">Rp.</span>
                                    </div>
                                    <input name="nominal" id="nominal" class="form-control format-number" type="text">
                                </div>
                            </div>
                        </div>
                        <div class="form-group row">
                            <label for="deskripsi" class="col-sm-3 col-form-label">Deskripsi</label>
                            <div class="col-sm-8">
                                <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3"></textarea>
                            </div>
                        </div>
                        <div id="info-pembayaran" style="display: none;">
                            <div class="form-group row">
                                <label for="sisa_bayar" class="col-sm-3 col-form-label">Sisa Bayar</label>
                                <div class="col-sm-5">
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">Rp.</span>
                                        </div>
                                        <input type="text" class="form-control" id="sisa_bayar" name="sisa_bayar"
                                            disabled>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group row mt-3">
                                <label for="terbayar" class="col-sm-3 col-form-label">Terbayar</label>
                                <div class="col-sm-5">
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">Rp.</span>
                                        </div>
                                        <input type="text" class="form-control" id="terbayar" name="terbayar"
                                            disabled>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary ms-1" id="submitBtn">
                            <span class="spinner-border spinner-border-sm mx-1 d-none" role="status"
                                aria-hidden="true"></span>
                            <span class="button-text">Simpan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalRiwayat" tabindex="-1" role="dialog" aria-labelledby="modalRiwayatLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header bg-indigo">
                    <h5 class="modal-title text-white font-weight-bold" id="modalRiwayatLabel">Riwayat Pembayaran Hutang
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <div class="font-weight-bold mb-2" id="riwayat-deskripsi"></div>
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <td width="30%">Nominal Hutang</td>
                                <td id="riwayat-nominal"></td>
                            </tr>
                            <tr>
                                <td>Terbayar</td>
                                <td id="riwayat-terbayar"></td>
                            </tr>
                            <tr>
                                <td>Sisa Bayar</td>
                                <td id="riwayat-sisa"></td>
                            </tr>
                        </table>
                    </div>
                    <div class="table-responsive">
                        <table class="table small table-bordered table-striped mb-0">
                            <thead>
                                <tr>
                                    <th width="5%">No</th>
                                    <th>Tanggal</th>
                                    <th>Sumber</th>
                                    <th>Nominal</th>
                                    <th>Keterangan</th>
                                    <th width="10%" class="text-center">Lampiran</th>
                                </tr>
                            </thead>
                            <tbody id="riwayat-tbody"></tbody>
                            <tfoot>
                                <tr>
                                    <th colspan="3" class="text-right">Total Pembayaran</th>
                                    <th id="riwayat-total" colspan="3"></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Keluar</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            $('.select-lokasi').select2({
                theme: 'bootstrap4',
                dropdownParent: $('#modalForm'),
                width: '100%',
                placeholder: 'Pilih Lokasi',
                allowClear: true,
            });
        });

        var permissions = @json($permissions);
        var showActionColumn = (permissions['lihat'] == 1 || permissions['edit'] == 1);

        $(function() {
            var table = $('.data-table').DataTable({
                processing: false,
                serverSide: false,
                ordering: false,
                responsive: true,
                ajax: {
                    url: "{{ route('rekap-hutang-supplier.index') }}",
                    data: function(d) {
                        d.filter_tanggal = $('#filter_tanggal').val();
                    }
                },
                columns: [
                    {
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'tanggal_hutang',
                        name: 'tanggal_hutang',
                        orderable: false,
                        searchable: true
                    },
                    {
                        data: 'lokasi',
                        name: 'lokasi',
                        orderable: false,
                        searchable: true
                    },
                    {
                        data: 'deskripsi',
                        name: 'deskripsi',
                        orderable: false,
                        searchable: true
                    },
                    {
                        data: 'nominal',
                        name: 'nominal',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'status',
                        name: 'status',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false,
                        visible: showActionColumn,
                        className: 'text-center'
                    }
                ],
                columnDefs: [{
                    targets: 0,
                    render: function(data, type, row, meta) {
                        return meta.row + meta.settings._iDisplayStart + 1;
                    }
                }]
            });

            $('#filter_tanggal').on('change', function() {
                table.ajax.reload();
            });
        });

        $(document).on('click', '.edit-button', function() {
            var url = $(this).data('url');
            $.get(url, function(response) {
                if (response.status === 'success') {
                    $('#modalFormLabel').text('Edit Hutang Supplier');
                    $('#primary_id').val(response.data.id);
                    $('#tanggal_hutang').val(response.data.tanggal_hutang);
                    $('#deskripsi').val(response.data.deskripsi);
                    $('#id_lokasi').val(response.data.id_lokasi).trigger('change');

                    let nominal = parseFloat(response.data.nominal);
                    $('#nominal').val(!isNaN(nominal) ? nominal.toLocaleString('id-ID') : '');

                    $('#info-pembayaran').show();
                    const terbayar = parseFloat(response.data.terbayar) || 0;
                    const sisaBayar = parseFloat(response.data.sisa_bayar) || 0;
                    $('#terbayar').val(terbayar.toLocaleString('id-ID'));
                    $('#sisa_bayar').val(sisaBayar.toLocaleString('id-ID'));

                    $('#modalForm').modal('show');
                }
            });
        });

        function escapeHtml(value) {
            return $('<div>').text(value === null || value === undefined ? '' : value).html();
        }

        $(document).on('click', '.riwayat-button', function() {
            var url = $(this).data('url');
            var tbody = $('#riwayat-tbody');

            tbody.html('<tr><td colspan="6" class="text-center">Memuat data...</td></tr>');
            $('#riwayat-deskripsi, #riwayat-nominal, #riwayat-terbayar, #riwayat-sisa, #riwayat-total').text('');

            $.get(url, function(response) {
                if (response.status !== 'success') {
                    return;
                }

                var data = response.data;
                $('#riwayat-deskripsi').text(data.hutang.deskripsi);
                $('#riwayat-nominal').text('Rp. ' + data.hutang.nominal);
                $('#riwayat-terbayar').text('Rp. ' + data.hutang.terbayar);
                $('#riwayat-sisa').text('Rp. ' + data.hutang.sisa_bayar);
                $('#riwayat-total').text('Rp. ' + data.total);

                if (!data.pembayaran.length) {
                    tbody.html('<tr><td colspan="6" class="text-center">Belum ada pembayaran.</td></tr>');
                } else {
                    var rows = '';
                    data.pembayaran.forEach(function(item, index) {
                        var lampiran = item.lampiran_url
                            ? '<a href="' + escapeHtml(item.lampiran_url) + '" target="_blank" class="btn btn-info btn-xs">Lihat</a>'
                            : '-';

                        rows += '<tr>' +
                            '<td class="text-center">' + (index + 1) + '</td>' +
                            '<td>' + escapeHtml(item.tanggal) + '</td>' +
                            '<td>' + escapeHtml(item.sumber) + '</td>' +
                            '<td class="text-right">Rp. ' + escapeHtml(item.nominal) + '</td>' +
                            '<td>' + escapeHtml(item.keterangan) + '</td>' +
                            '<td class="text-center">' + lampiran + '</td>' +
                            '</tr>';
                    });
                    tbody.html(rows);
                }

                $('#modalRiwayat').modal('show');
            }).fail(function() {
                tbody.html('<tr><td colspan="6" class="text-center text-danger">Gagal memuat data riwayat.</td></tr>');
                $('#modalRiwayat').modal('show');
            });
        });

        $('#modalForm').on('hidden.bs.modal', function() {
            $('#formData')[0].reset();
            $('#primary_id').val('');
            $('#info-pembayaran').hide();
            $('.is-invalid').removeClass('is-invalid');
            $('.invalid-feedback').remove();

            let submitBtn = $('#submitBtn');
            submitBtn.find('.spinner-border').addClass('d-none');
            submitBtn.find('.button-text').text('Simpan');
            submitBtn.prop('disabled', false);
        });

        $('#formData').on('submit', function(e) {
            e.preventDefault();

            let submitBtn = $('#submitBtn');
            let spinner = submitBtn.find('.spinner-border');
            let btnText = submitBtn.find('.button-text');

            spinner.removeClass('d-none');
            btnText.text('Menyimpan...');
            submitBtn.prop('disabled', true);

            let id = $('#primary_id').val();
            let url = '{{ route('rekap-hutang-supplier.update', ['rekap_hutang_supplier' => ':id']) }}'.replace(':id', id);

            $('.is-invalid').removeClass('is-invalid');
            $('.invalid-feedback').remove();

            let formData = new FormData(this);
            formData.append('_method', 'PUT');

            $.ajax({
                url: url,
                method: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                success: function() {
                    $('#modalForm').modal('hide');
                    audio.play();
                    toastr.success("Hutang supplier berhasil diupdate!", "BERHASIL", {
                        progressBar: true,
                        timeOut: 3500,
                        positionClass: "toast-bottom-right",
                    });
                    $('.data-table').DataTable().ajax.reload();
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        audio.play();
                        toastr.error("Ada inputan yang salah!", "GAGAL!", {
                            progressBar: true,
                            timeOut: 3500,
                            positionClass: "toast-bottom-right",
                        });

                        let errors = xhr.responseJSON.errors;
                        $.each(errors, function(key, val) {
                            let input = $('#' + key);
                            input.addClass('is-invalid');
                            input.parent().find('.invalid-feedback').remove();
                            input.parent().append(
                                '<span class="invalid-feedback" role="alert"><strong>' + val[0] + '</strong></span>'
                            );
                        });
                    } else {
                        audio.play();
                        toastr.error("Gagal memperbarui data.", "GAGAL!", {
                            progressBar: true,
                            timeOut: 3500,
                            positionClass: "toast-bottom-right",
                        });
                    }

                    spinner.addClass('d-none');
                    btnText.text('Simpan');
                    submitBtn.prop('disabled', false);
                }
            });
        });
    </script>
@endpush
