<div id="microsoft">
    @if (config('app.env') == 'local')
        <iframe src='https://view.officeapps.live.com/op/embed.aspx?src=https://luk.staff.ugm.ac.id/mmp/Harsono/SelfDirectedLearning.pptx' width='100%' height='100%' frameborder='0'></iframe>
    @else
        {{-- Office Online mengambil file dari servernya sendiri (tanpa sesi login), jadi memakai URL bertanda tangan yang berlaku 5 menit (pengecualian yang disetujui: link dapat dibuka tanpa login selama masa berlaku dan file diambil oleh server Microsoft). Tanda tangan relatif (tanpa skema/host) agar tetap valid di belakang reverse proxy. --}}
        <iframe src="https://view.officeapps.live.com/op/embed.aspx?src={{ urlencode(url(\Illuminate\Support\Facades\URL::temporarySignedRoute('material.office', now()->addMinutes(5), ['content' => $item->id, 'filename' => 'materi.'.(strtolower(pathinfo((string) $item->file, PATHINFO_EXTENSION)) ?: 'pptx')], false))) }}" width="100%" height="100%" frameborder="0"></iframe>
    @endif
</div>

<style type="text/css">
    #microsoft {
        width: 100% !important;
        height: 70vh !important;
    }
    div[aria-label="Pop-out"] {
        display: none;
    }
    div[aria-label="toolbar"] {
        width: 52px;
    }
</style>
