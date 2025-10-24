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
                                {!! Form::model($data, [
                                    'url' => 'setting/watzap/update',
                                    'method' => 'post',
                                    'autocomplete' => 'off',
                                    'id' => 'my-form',
                                    'files' => 'true',
                                ]) !!}
                                {!! Form::hidden('id', $data->id) !!}
                                <div class="row mb-4">
                                    <label for="horizontal-email-input" class="col-sm-3 col-form-label">Api Key <span
                                            class="text-danger">*</span></label>
                                    <div class="col-sm-9">
                                        <div class="ui search focus">
                                            <div class="ui left icon input swdh19">
                                                {!! Form::text('api_key_watzap', null, [
                                                    'class' => $errors->has('api_key_watzap') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore',
                                                    'id' => 'code_token',
                                                    'placeholder' => 'Api Key',
                                                ]) !!}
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
                                                {!! Form::text('number_key_watzap', null, [
                                                    'class' => $errors->has('number_key_watzap') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore',
                                                    'placeholder' => 'Number Key',
                                                ]) !!}
                                            </div>
                                            {!! $errors->first('number_key_watzap', '<div class="invalid-feedback">:message</div>') !!}
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-4">
                                    @if (!empty($data->api_key_watzap))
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
                                {!! Form::close() !!}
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
            $.ajax({
                url: '{{ url('setting/watzap/info') }}',
                type: 'get',
                data: {
                    token: $('#code_token').val()
                },
                success: function(data) {
                    $('#sender_wa').append(data.data.licenses_key[0].wa_number);
                    $('#expired_wa').append(data.data.expires_on);
                    $('#status_wa').append(data.data.licenses_key[0].is_connected);
                },
                error: function(exception) {
                    console.log(exception.statusText);
                }
            });
        });
    </script>
@endsection
