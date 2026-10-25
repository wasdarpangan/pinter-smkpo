@extends('layouts.app')

@section('title', 'My Profile')

@section('content')
@include('partials.verify_email_banner')
<div class="_216b01">
    <div class="container-fluid">			
        <div class="row justify-content-md-center">
            <div class="col-md-10">
                <div class="section3125 rpt145">							
                    <div class="row">						
                        <div class="col-lg-7">
                            <a href="{{url('profile/edit')}}" class="_216b22">										
                                <span><i class="uil uil-cog"></i></span>Pengaturan
                            </a>
                            <div class="dp_dt150">						
                                <div class="img148">
                                    <img src="{{ getProfilePhotoPath() }}" alt="">										
                                </div>
                                <div class="prfledt1">
                                    <h2>{{session('name')}} <svg style="color: white" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"> <path fill-rule="evenodd" clip-rule="evenodd" d="M6.26701 3.45496C6.91008 3.40364 7.52057 3.15077 8.01158 2.73234C9.15738 1.75589 10.8426 1.75589 11.9884 2.73234C12.4794 3.15077 13.0899 3.40364 13.733 3.45496C15.2336 3.57471 16.4253 4.76636 16.545 6.26701C16.5964 6.91008 16.8492 7.52057 17.2677 8.01158C18.2441 9.15738 18.2441 10.8426 17.2677 11.9884C16.8492 12.4794 16.5964 13.0899 16.545 13.733C16.4253 15.2336 15.2336 16.4253 13.733 16.545C13.0899 16.5964 12.4794 16.8492 11.9884 17.2677C10.8426 18.2441 9.15738 18.2441 8.01158 17.2677C7.52057 16.8492 6.91008 16.5964 6.26701 16.545C4.76636 16.4253 3.57471 15.2336 3.45496 13.733C3.40364 13.0899 3.15077 12.4794 2.73234 11.9884C1.75589 10.8426 1.75589 9.15738 2.73234 8.01158C3.15077 7.52057 3.40364 6.91008 3.45496 6.26701C3.57471 4.76636 4.76636 3.57471 6.26701 3.45496ZM13.7071 8.70711C14.0976 8.31658 14.0976 7.68342 13.7071 7.29289C13.3166 6.90237 12.6834 6.90237 12.2929 7.29289L9 10.5858L7.70711 9.29289C7.31658 8.90237 6.68342 8.90237 6.29289 9.29289C5.90237 9.68342 5.90237 10.3166 6.29289 10.7071L8.29289 12.7071C8.68342 13.0976 9.31658 13.0976 9.70711 12.7071L13.7071 8.70711Z" fill="white"></path> </svg></h2>
                                    <span>{{session('position')}}</span>
                                </div>										
                            </div>
                            <ul class="_ttl120">                            
                                <li>
                                    <div class="_ttl121">
                                        <div class="_ttl122">Pelatihan Saya</div>
                                        <div class="_ttl123">{{$data['total_mycourse']}}</div>
                                    </div>
                                </li>
                                <li>
                                    <div class="_ttl121">
                                        <div class="_ttl122">Sertifikat Saya</div>
                                        <div class="_ttl123">{{ count($certificates) }}</div>
                                    </div>
                                </li>
                                <li>
                                    <div class="_ttl121">
                                        <div class="_ttl122">Ulasan Pelatihan</div>
                                        <div class="_ttl123">0</div>
                                    </div>
                                </li>
                                <li>
                                    <div class="_ttl121">
                                        <div class="_ttl122">Komentar Pelatihan</div>
                                        <div class="_ttl123">0</div>
                                    </div>
                                </li>
                            </ul>
                        </div>
                        <div class="col-lg-5">
                            <a href="{{url('profile/edit')}}" class="_216b12">										
                                <span><i class="uil uil-cog"></i></span>Pengaturan
                            </a>
                            <div class="rgt-145"></div>
                            <ul class="_bty149">
                                <li><button class="studio-link-btn btn500" onclick="window.location.href = '{{url('profile/password')}}';"><i class="fa fa-lock"></i> Perbarui Kata Sandi</button></li>								
                                <li><button class="msg125 btn500" onclick="window.location.href = '{{url('profile/edit')}}';"><i class="fa fa-edit"></i> Sunting</button></li>								
                            </ul>
                            
                        </div>													
                    </div>							
                </div>							
            </div>															
        </div>
    </div>
</div>
<div class="_215b15">
    <div class="container-fluid">
        <div class="row">
            <div class="col-lg-12">						
                <div class="course_tabs">
                    <nav>
                        <div class="nav nav-tabs tab_crse" id="nav-tab" role="tablist">
                            <a class="nav-item nav-link active" id="nav-about-tab" data-toggle="tab" href="#nav-about" role="tab" aria-selected="true">Tentang</a>
                            <a class="nav-item nav-link" id="nav-courses-tab" data-toggle="tab" href="#nav-courses" role="tab" aria-selected="false">Pelatihan Saya</a>
                            <a class="nav-item nav-link" id="nav-certificate-tab" data-toggle="tab" href="#nav-certificate" role="tab" aria-selected="false">Sertifikat Saya</a>
                            <a class="nav-item nav-link" id="nav-reviews-tab" data-toggle="tab" href="#nav-reviews" role="tab" aria-selected="false">Ulasan Pelatihan</a>
                            <a class="nav-item nav-link" id="nav-comment-tab" data-toggle="tab" href="#nav-comment" role="tab" aria-selected="false">Komentar Pelatihan</a>
                        </div>
                    </nav>						
                </div>
            </div>
        </div>
    </div>
</div>

<div class="_215b17">
    <div class="container-fluid" style="min-height: 50vh;">
        <div class="row">
            @include('layouts.notification')            
            <div class="col-lg-12">
                <div class="course_tab_content">
                    <div class="tab-content" id="nav-tabContent">
                        <div class="tab-pane fade show active" id="nav-about" role="tabpanel">
                            <div class="_htg451">
                                <div class="_htg452">
                                    <h3>Tentang Saya</h3>                                    
                                    <table class="table ucp-table earning__table">
                                        <tr>
                                            <th>Jenis Pendaftaran</th>
                                            <td>{{$user->type}}</td>
                                        </tr>
                                        <tr>
                                            <th>Nama Pengguna</th>
                                            <td>{{$user->name}}</td>
                                        </tr>
                                        <tr>
                                            <th>NIK</th>
                                            <td>{{$user->nik}}</td>
                                        </tr>
                                        <tr>
                                            <th>No. Whatsapp</th>
                                            <td>{{$user->phone_number}}</td>
                                        </tr>
                                        <tr>
                                            <th>Alamat</th>
                                            <td>{{$user->address}}</td>
                                        </tr>
                                        <tr>
                                            <th>Perusahaan</th>
                                            <td>{{$user->company_name}}</td>
                                        </tr>
                                        <tr>
                                            <th>Jabatan</th>
                                            <td>{{$user->position}}</td>
                                        </tr>
                                        <tr>
                                            <th>Login Terakhir</th>
                                            <td>{{$user->last_login_at}}</td>
                                        </tr>

                                    </table>
                                </div>																	
                            </div>							
                        </div>
                        <div class="tab-pane fade" id="nav-courses" role="tabpanel">
                            <div class="crse_content">
                                <h3>Pelatihan Saya ({{$data['total_mycourse']}})</h3>
                                <div class="_14d25">
                                    <div class="row">
                                        @foreach ($data['total_mycourse_detail'] as $key=>$item)
                                        <div class="col-lg-3 col-md-4">
                                            <div class="fcrse_1 mt-30">
                                                <a href="javascript:void(0)" class="fcrse_img">
                                                    <img src="{{ url('storage/'.$item->image) }}" alt="">
                                                    <div class="course-overlay">
                                                        @if (getDiffInDays($item->created_at) <= 3)
                                                            <div class="badge_seller">New</div>
                                                        @endif
                                                        <div class="crse_reviews">
                                                            <i class="uil uil-star"></i> {{ mt_rand(3*10, 5*10) / 10 }}
                                                        </div>
                                                        <span class="play_btn1"><i class="uil uil-play"></i></span>                                                        
                                                    </div>
                                                </a>
                                                <div class="fcrse_content">                                                    
                                                    <div class="vdtodt">
                                                        <span class="vdt14">0 Pengguna</span>
                                                        <span class="vdt14">{{ intervalTime($item->created_at) }}</span>
                                                    </div>
                                                    <a href="javascript:void(0)" class="crse14s">{{ $item->title }}</a>
                                                    <div class="auth1lnkprce">
                                                        <p class="cr1fot">{{ $item->category }}</p>
                                                    </div>
                                                </div>
                                            </div>	
                                        </div>
                                        @endforeach                                    
                                    </div>
                                </div>		
                            </div>
                        </div>       
                        <div class="tab-pane fade" id="nav-certificate" role="tabpanel">
                            <div class="crse_content">
                                <h3>Sertifikat Saya</h3>
                                <div class="_14d25">
                                    <div class="row">
                                        <div class="table-cerificate">
                                            <div class="table-responsive">
                                                <table class="table ucp-table" id="content-table">
                                                    <thead class="thead-s">
                                                        <tr>
                                                            <th class="text-center" scope="col">No</th>
                                                            <th scope="col">Judul</th>
                                                            <th class="text-center" scope="col">Dibuat</th>
                                                            <th class="text-center" scope="col">Aksi</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse ($certificates as $key2 => $certificate)
                                                            <tr>
                                                                <td class="text-center">{{ $key2+1 }}</td>
                                                                <td class="text-left">{{ $certificate->course->title }}</td>
                                                                <td class="text-center">{{ date('d F Y', strtotime($certificate->feedback_at)) }}</td>
                                                                <td class="text-center">
                                                                    <a href="{{ url('mycourse/certificate?id='.$certificate->id) }}" class="download_btn" style="margin-top: 0px;" target="_blank"><span class="fa fa-download"></span> Download Sertifikat</a>
                                                                </td>
                                                            </tr>
                                                        @empty
                                                            <tr>
                                                                <td class="text-center" colspan="4">Tidak ada data tersedia</td>
                                                            </tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>		
                            </div>
                        </div>       
                        <div class="tab-pane fade" id="nav-reviews" role="tabpanel">
                            <div class="crse_content">
                                <h3>Ulasan Pelatihan</h3>
                                <div class="_14d25">
                                    <div class="row">
                                        <div class="table-cerificate">
                                            <div class="table-responsive">
                                                <table class="table ucp-table" id="content-table">
                                                    <thead class="thead-s">
                                                        <tr>
                                                            <th class="text-center" scope="col">No.</th>
                                                            <th scope="col">Judul</th>
                                                            <th class="text-center" scope="col">Rate</th>
                                                            <th class="text-center" scope="col">Ulasan</th>
                                                            <th class="text-center" scope="col">View</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>                                                        
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>		
                            </div>
                        </div>     
                        <div class="tab-pane fade" id="nav-comment" role="tabpanel">
                            <div class="crse_content">
                                <h3>Komentar Pelatihan</h3>
                                <div class="_14d25">
                                    
                                </div>		
                            </div>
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
        $( document ).ready(function(){
            $('.wrapper').addClass('_bg4586');
            $('#container-main').removeClass('container-fluid');
        });
    </script>
@endsection
