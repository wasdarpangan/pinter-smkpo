@extends('layouts.app')

@section('title', $title.' Kategori Dokumen')

@section('content')
<div class="row">
    <div class="col-lg-12 mb-30"> 
        <h2 class="st_title mb-0"><i class="uil uil-database-alt"></i> {{ $title }} Kategori Dokumen</h2>
    </div>
    @include('layouts.notification')
    <div class="col-lg-12" style="min-height: 80vh;">
        <div class="top_countries">
            <div class="top_countries_title">
                <h2>Form {{ $title }} Kategori Dokumen</h2>
            </div>
            <div class="statement_content">
                @if ($action == 'category')
                    {{ html()->form('POST', url('sharing/document/store-category'))->attributes(['id' => 'my-form'])->acceptsFiles()->open() }}
                    {{ html()->hidden('id', $parent_id) }}
                @else
                    {{ html()->modelForm($data, 'POST', url('sharing/document/update-category'))->attributes(['id' => 'my-form'])->acceptsFiles()->open() }}
                    {{ html()->hidden('id', $data->id) }}
                @endif
                <div class="row mb-3">                    
                    <div class="col-md-9">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Nama Dokumen <span class="text-danger">*</span></label>
                            <div class="ui left icon input swdh19">
                                {{ html()->text('title', null)->attributes(['class' => $errors->has('title') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore', 'placeholder' => 'Kategori Dokumen', 'autocomplete' => "off"]) }}
                            </div>
                            {!! $errors->first('title', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="ui search focus">
                            <label class="form-label font-weight-bold">Kategori <span class="text-danger">*</span></label>
                            <div class="ui hj145 dropdown prompt srch_explore @error('category') is-invalid @enderror selection" style="width:100%">
                                {{ html()->select('category', $list['category'], null)->attributes(['class' => $errors->has('category') ? 'prompt srch_explore is-invalid' : 'prompt srch_explore'])->placeholder('Choose ..') }}
                                <i class="dropdown icon"></i>
                                <div class="default text">Choose ...</div>
                                <div class="menu" tabindex="-1">
                                    @foreach ($list['category'] as $key => $item)
                                        <div class="item" data-value="{{$key}}">{{$item}}</div>
                                    @endforeach
                                </div>
                            </div>
                            {!! $errors->first('category', '<div class="invalid-feedback">:message</div>') !!}
                        </div>
                    </div>
                </div>
                <div>
                    <button class="btn btn-danger" type="submit" id="btn-submit"><i class="fa fa-save"></i> Kirim</button>
                    <a class="btn btn-primary" href="{{ url('/sharing/document/index') }}"><i class="fa fa-arrow-left"></i> Kembali </a>
                </div>
                {{ html()->closeModelForm() }}
            </div>
        </div>
    </div>
</div>
@endsection

@section('css')
    
@endsection

@section('js')
    <script type="text/javascript">
        $(function() {
            $("#my-form").submit(function (e) {
                $("#btn-submit").attr('disabled', true);
                $('#btn-submit').html('<span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span> Loading...');
                return true;
            });
        });
    </script>
@endsection
