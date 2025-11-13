<table>
    <thead>
        <tr>
            <th>No</th>
            <th>Judul Pelatihan</th>
            <th>Nama Peserta</th>
            <th>Rating</th>
            <th>Ulasan</th>
            <th>Tanggal Ulasan</th>
        </tr>
    </thead>
    <tbody>
        @foreach($items as $key => $item)
            <tr>
                <td>{{ $key + 1 }}</td>
                <td>{{ $item->judul_pelatihan ?? $item->title }}</td>
                <td>{{ $item->nama_peserta ?? $item->user_name }}</td>
                <td>{{ $item->rating }}</td>
                <td>{{ $item->feedback }}</td>
                <td>{{ $item->created_at ? date('d-m-Y H:i', strtotime($item->created_at)) : '-' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
