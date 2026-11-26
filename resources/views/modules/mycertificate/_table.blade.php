{{-- Certificate list of the logged-in participant ($certificates: enrolments with certificate = true).
     Download only for an issued certificate: status Selesai with a certificate number,
     the same rule as mycourse/certificate itself. --}}
@if (count($certificates) === 0)
    <div class="thm-empty">
        <i class="uil uil-award thm-empty__icon" aria-hidden="true"></i>
        <p class="thm-empty__title">Belum ada sertifikat</p>
        <p class="thm-empty__text">Sertifikat terbit setelah Anda lulus Post Test dan mengisi feedback pelatihan.</p>
        <div class="thm-empty__action"><a href="{{ url('mycourse/index') }}" class="btn btn-primary">Ke Pelatihan Saya</a></div>
    </div>
@else
    {{-- Courses that must be taken again: "Wajib Diulang" and "Ambil Ulang" (one query for the whole list). --}}
    @php($recert = \App\Services\Learning\Recertification::states(collect($certificates)))
    <div class="table-responsive">
        <table class="table ucp-table mb-0 thm-stack-table">
            <thead class="thead-s">
                <tr>
                    <th class="text-center" scope="col">No</th>
                    <th scope="col">Pelatihan</th>
                    <th scope="col">Nomor sertifikat</th>
                    <th scope="col">Tanggal terbit</th>
                    <th scope="col">Status</th>
                    <th class="text-right" scope="col">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($certificates as $key => $item)
                    @php($issued = $item->status === 'Selesai' && filled($item->certificate_number))
                    <tr>
                        <td class="text-center align-middle thm-stack-table__hide">{{ $key + 1 }}</td>
                        <td class="align-middle" data-label="Pelatihan">{{ optional($item->course)->title }}</td>
                        <td class="align-middle" data-label="Nomor">{{ $item->certificate_number ?: '-' }}</td>
                        <td class="align-middle text-nowrap" data-label="Tanggal terbit">{{ $item->feedback_at ? IndonesianDate(date('Y-m-d', strtotime($item->feedback_at))) : '-' }}</td>
                        <td class="align-middle" data-label="Status">
                            @if ($issued && $recert[(string) $item->id]['due'])
                                <span class="thm-badge thm-badge--warning">{{ \App\Services\Learning\Recertification::LABEL_DUE }}</span>
                            @elseif ($issued)
                                <span class="thm-badge thm-badge--success">Terbit</span>
                            @else
                                <span class="thm-badge thm-badge--neutral">Belum terbit</span>
                            @endif
                        </td>
                        <td class="align-middle text-right" data-label="Aksi">
                            @if ($issued)
                                <a href="{{ url('mycourse/certificate?id='.$item->id) }}" class="btn btn-sm btn-success text-nowrap" target="_blank" rel="noopener"><i class="uil uil-file-download" aria-hidden="true"></i> Unduh</a>
                                @if ($recert[(string) $item->id]['can_retake'])
                                    {{-- A new enrolment; this certificate and its number stay valid. --}}
                                    <form method="POST" action="{{ url('course/retake') }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="id" value="{{ getEncryptId($item->course_id) }}">
                                        <button type="submit" class="btn btn-sm btn-warning text-nowrap"><i class="uil uil-redo" aria-hidden="true"></i> Ambil Ulang</button>
                                    </form>
                                @endif
                            @else
                                <span class="text-muted small">Selesaikan feedback</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
