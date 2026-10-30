@extends('layouts.app')

@section('title', 'Whatsapp')

@section('content')
    <div class="row">
        <div class="col-lg-12">
            <h2 class="st_title"><i class="uil uil-whatsapp"></i> Whatsapp</h2>
        </div>
    </div>
    <div class="row">
        <div class="col-lg-12">
            <div class="top_countries mb-2">
                <div class="setting_tabs">
                    <ul class="nav nav-pills mb-2 mt-2 ml-2" id="pills-tab" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" href="">Watzap</a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="tab-content" style="min-height: 100vh;">
                <div class="row">
                    @include('layouts.notification')
                    <div class="col-xl-12">
                        <div class="top_countries">
                            <div class="statement_content">
                                {{ html()->modelForm($data, 'POST', url('setting/watzap/update'))->attributes(['autocomplete' => 'off', 'id' => 'my-form'])->acceptsFiles()->open() }}
                                {{ html()->hidden('id', $data->id) }}
                                @if (!empty($plaintextColumns))
                                <div class="row mb-4">
                                    <div class="col-sm-12">
                                        <div class="alert alert-warning mb-0">
                                            Kredensial masih tersimpan sebagai plaintext ({{ implode(', ', $plaintextColumns) }}). Jalankan migration atau simpan ulang isian tersebut di halaman ini agar tersimpan terenkripsi.
                                        </div>
                                    </div>
                                </div>
                                @endif
                                <div class="row mb-4">
                                    <div class="col-sm-12">
                                        <div class="alert alert-info mb-0">
                                            @if ($watzapSource === \App\Services\Settings\AppCredentials::SOURCE_ENV)
                                                API key yang dipakai: <b>environment</b> (<code>WATZAP_API_KEY</code> terisi). Isian di bawah tidak dipakai selama <code>WATZAP_API_KEY</code> terisi.
                                            @elseif ($watzapSource === \App\Services\Settings\AppCredentials::SOURCE_DATABASE)
                                                API key yang dipakai: <b>isian di halaman ini</b> (<code>WATZAP_API_KEY</code> kosong).
                                            @else
                                                Whatsapp belum dikonfigurasi: <code>WATZAP_API_KEY</code> kosong dan API key di bawah belum diisi.
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-4">
                                    <label for="horizontal-email-input" class="col-sm-3 col-form-label">Api Key <span
                                            class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        <div class="ui search focus">
                                            <div class="ui left icon input swdh19">
                                                {{ html()->password('api_key_watzap')->attributes(['class' => $errors->has('api_key_watzap') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => !empty($data->api_key_watzap) ? 'Tersimpan - kosongkan bila tidak diubah' : 'Api Key', 'autocomplete' => 'new-password']) }}
                                            </div>
                                            {!! $errors->first('api_key_watzap', '<div class="invalid-feedback">:message</div>') !!}
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-4">
                                    <label for="horizontal-email-input" class="col-sm-3 col-form-label">Number Key <span
                                            class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        <div class="ui search focus">
                                            <div class="ui left icon input swdh19">
                                                {{ html()->password('number_key_watzap')->attributes(['class' => $errors->has('number_key_watzap') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => !empty($data->number_key_watzap) ? 'Tersimpan - kosongkan bila tidak diubah' : 'Number Key', 'autocomplete' => 'new-password']) }}
                                            </div>
                                            {!! $errors->first('number_key_watzap', '<div class="invalid-feedback">:message</div>') !!}
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-4">
                                    @if ($watzapSource)
                                        <div class="col-sm-3"></div>
                                        <div class="col-sm-9">
                                            <table class="table table-bordered footable table-hover dataTable no-footer"
                                                width="100%" style="width: 100%;" id="table_device">
                                                <tr>
                                                    <th>Sender Whatsapp</th>
                                                    <td><i id="sender_wa"></i></td>
                                                </tr>
                                                <tr>
                                                    <th>Expired At</th>
                                                    <td><i id="expired_wa"></i></td>
                                                </tr>
                                                <tr>
                                                    <th>Status Whatsapp</th>
                                                    <td><i id="status_wa"></i></td>
                                                </tr>
                                            </table>
                                        </div>
                                    @endif
                                </div>


                                <div class="row justify-content-end">
                                    <div class="col-sm-9">
                                        <div>
                                            <button type="submit" class="btn btn-danger w-md" id="btn-submit"><i
                                                    class="fa fa-save"></i> Update</button>
                                        </div>
                                    </div>
                                </div>
                                {{ html()->closeModelForm() }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('css')

@endsection

@section('js')
    <script type="text/javascript">
        $(document).ready(function() {
            if (!$('#table_device').length) {
                return;
            }
            // Status key yang sedang aktif; key tidak pernah dikirim dari/ke browser.
            $.ajax({
                url: '{{ url('setting/watzap/info') }}',
                type: 'get',
                success: function(data) {
                    $('#sender_wa').text(data.wa_number || '-');
                    $('#expired_wa').text(data.expires_on || '-');
                    $('#status_wa').text(data.message ? data.message : (data.is_connected ? 'true' : 'false'));
                },
                error: function(exception) {
                    console.log(exception.statusText);
                }
            });
        });
    </script>
@endsection
