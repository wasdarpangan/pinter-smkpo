{{-- Apply the saved grid/list choice before the documents are painted (no flash). --}}
<script>
    try { if (window.localStorage.getItem('pinterInfoView') === 'list') { document.getElementById('inf').classList.add('inf--list'); } } catch (e) {}
</script>
