<table>
	<tr>
		<td colspan="11">Data Tiket Pelaporan</td>
	</tr>
	<tr>
		<td colspan="11">per {{ date('Y-m-d H:i:s') }} WIB</td>
	</tr>
	<tr>
		<td></td>
	</tr>
	<tr>
	    <td align="center" valign="middle"><strong>No</strong></td>
	    <td align="center" valign="middle"><strong>Kode</strong></td>
	    <td align="center" valign="middle"><strong>Judul</strong></td>
	    <td align="center" valign="middle"><strong>Deskripsi</strong></td>
	    <td align="center" valign="middle"><strong>File Pendukung</strong></td>
	    <td align="center" valign="middle"><strong>Nama Pelapor</strong></td>
	    <td align="center" valign="middle"><strong>Waktu Pelaporan</strong></td>
	    <td align="center" valign="middle"><strong>Status</strong></td>
	    <td align="center" valign="middle"><strong>Nama Admin</strong></td>
	    <td align="center" valign="middle"><strong>Hasil Tindak Lanjut</strong></td>
	    <td align="center" valign="middle"><strong>Waktu Tindak Lanjut</strong></td>
	</tr>
	@foreach ($items as $key => $item)
		<tr>
			<td align="center" valign="middle">{{ $key+1 }}</td>
			<td align="center" valign="middle">{{ $item->code }}</td>
			<td align="left" valign="middle">{{ $item->subject }}</td>
			<td align="left" valign="middle">{{ $item->description }}</td>
			<td align="left" valign="middle">{{ $item->file_support ? route('file.ticket', ['ticket' => $item->id]) : '' }}</td>
			<td align="left" valign="middle">{{ $item->user_name }}</td>
			<td align="center" valign="middle">{{ date('Y-m-d H:i:s', strtotime($item->created_at)) }}</td>
			<td align="center" valign="middle">{{ $item->status }}</td>
			<td align="left" valign="middle">{{ $item->admin_name }}</td>
			<td align="left" valign="middle">{{ $item->respond }}</td>
			<td align="center" valign="middle">{{ $item->respond_at }}</td>
		</tr>
	@endforeach
</table>