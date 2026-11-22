@if ($item->previewable())
    <div class="inf-actions{{ !empty($compact) ? ' inf-actions--compact' : '' }}">
        <a href="{{ route('file.preview', $item->id) }}" target="_blank" rel="noopener" class="inf-btn inf-btn--soft" aria-label="Lihat {{ $item->title }} (tab baru)"><i class="uil uil-eye" aria-hidden="true"></i> Lihat</a>
        <a href="{{ route('downloadSmkpo', $item->id) }}" class="inf-btn inf-btn--primary" aria-label="Unduh {{ $item->title }}"><i class="uil uil-import" aria-hidden="true"></i> Unduh</a>
    </div>
@else
    <div class="inf-actions inf-actions--download{{ !empty($compact) ? ' inf-actions--compact' : '' }}">
        <span class="inf-nopreview" title="Jenis file ini tidak dapat dibuka di browser. Silakan unduh untuk membukanya."><i class="uil uil-info-circle" aria-hidden="true"></i> Pratinjau tidak tersedia</span>
        <a href="{{ route('downloadSmkpo', $item->id) }}" class="inf-btn inf-btn--primary" aria-label="Unduh {{ $item->title }}"><i class="uil uil-import" aria-hidden="true"></i> Unduh</a>
    </div>
@endif
