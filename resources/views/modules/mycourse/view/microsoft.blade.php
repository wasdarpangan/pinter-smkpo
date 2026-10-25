<div id="microsoft">
    @if (config('app.env') == 'local')
        <iframe src='https://view.officeapps.live.com/op/embed.aspx?src=https://luk.staff.ugm.ac.id/mmp/Harsono/SelfDirectedLearning.pptx' width='100%' height='100%' frameborder='0'></iframe>
    @else
        <iframe src='https://view.officeapps.live.com/op/embed.aspx?src={{ url('storage/') }}/{{ $item->file }}' width='100%' height='100%' frameborder='0'></iframe>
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