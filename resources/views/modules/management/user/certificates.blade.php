{{-- Issued certificates of one user (Manajemen Pengguna > Sertifikat). Same access as Detail. --}}
<div class="modal-dialog modal-lg">
    <div class="modal-content">
        <div class="modal-header">
            <h4 class="modal-title" id="exampleModalLabel">Sertifikat &mdash; {{ $user->name }}</h4>
            <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        <div class="modal-body">
            @if ($certificates->isEmpty())
                <div class="thm-empty">
                    <i class="uil uil-award thm-empty__icon" aria-hidden="true"></i>
                    <p class="thm-empty__title">Belum ada sertifikat</p>
                    <p class="thm-empty__text">Pengguna ini belum memperoleh sertifikat pelatihan.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table ucp-table mb-0 thm-stack-table">
                        <thead>
                            <tr>
                                <th scope="col">Pelatihan</th>
                                <th scope="col">Nomor Sertifikat</th>
                                <th scope="col">Terbit</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($certificates as $item)
                                @php($due = $recert[(string) $item->id]['due'] ?? false)
                                <tr>
                                    <td data-label="Pelatihan">{{ optional($item->course)->title ?? '-' }}</td>
                                    <td data-label="Nomor" class="text-nowrap">{{ $item->certificate_number }}</td>
                                    <td data-label="Terbit" class="text-nowrap">{{ $item->feedback_at ? IndonesianDate(date('Y-m-d', strtotime($item->feedback_at))) : '-' }}</td>
                                    <td data-label="Status">
                                        @if ($due)
                                            <span class="thm-badge thm-badge--warning">{{ \App\Services\Learning\Recertification::LABEL_DUE }}</span>
                                        @else
                                            <span class="thm-badge thm-badge--success">{{ \App\Services\Learning\Recertification::LABEL_DONE }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
        </div>
    </div>
</div>
