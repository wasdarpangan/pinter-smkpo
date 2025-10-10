@extends('layouts.app')

@section('title', 'Role')

@section('content')
<div class="row">
    <div class="col-lg-12">	
        <h2 class="st_title"><i class="uil uil-user-exclamation"></i> Role</h2>
    </div>					
</div>
<div class="row" style="min-height: 80vh;">
    <div class="col-12">
        <div class="mt-10">
            <div class="card_dash1">
                <div class="card_dash_left1">
                    <i class="uil uil-user-exclamation"></i>
                    <h1>Datftar Role {{config('app.name')}}</h1>
                </div>
            </div>
            <div class="table-cerificate">
                <div class="table-responsive">
                    <table class="table ucp-table" id="content-table">
                        <thead class="thead-s">
                            <tr>
                                <th class="text-center" width="80px" scope="col">No.</th>
                                <th scope="col">Nama</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($role as $key=>$item)
                                <tr>
                                    <td>{{$key+1}}</td>
                                    <td>{{$item->name}}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('css')
    
@endsection

@section('js')
    
@endsection