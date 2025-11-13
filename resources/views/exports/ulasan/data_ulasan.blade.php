<table>
    <tr>
        <td colspan="10" style="font-weight:bold;font-size:16px;">Daftar Data Ulasan</td>
    </tr>
    <tr>
        <td colspan="10">per {{ now()->setTimezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</td>
    </tr>
    <tr></tr>
    <thead>
        <tr>
            <th>No</th>
            <th>Nama Peserta</th>
            <th>Jenis User (Pelaku Usaha/Pengawas)</th>
            <th>Email</th>
            <th>Nama Perusahaan/Instansi</th>
            <th>Judul Pelatihan</th>
            <th>Rating</th>
            <th>Ulasan</th>
            <th>Tanggal Ulasan</th>
            <th>Status Akun</th>
        </tr>
    </thead>
    <tbody>
        @foreach($items as $key => $item)
            <tr>
                <td>{{ $key + 1 }}</td>
                <td>{{ $item->nama_peserta ?? $item->user_name }}</td>
                <td>{{ $item->jenis_user ?? '-' }}</td>
                <td>{{ $item->email ?? '-' }}</td>
                <td>{{ $item->perusahaan ?? '-' }}</td>
                <td>{{ $item->judul_pelatihan ?? $item->title }}</td>
                <td>{{ $item->rating }}</td>
                <td>{{ $item->feedback }}</td>
                <td>{{ $item->created_at ? date('d-m-Y H:i', strtotime($item->created_at)) : '-' }} WIB</td>
                <td>{{ $item->status_akun ?? '-' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
