<table>
	<tr>
		<td colspan="9">Daftar Data Sertifikat Yang Diterbitkan</td>
	</tr>
	<tr>
		<td colspan="9">per {{ date('Y-m-d H:i:s') }} WIB</td>
	</tr>
	<tr>
		<td></td>
	</tr>
	<tr>
	    <td align="center" valign="middle"><strong>No</strong></td>
	    <td align="center" valign="middle"><strong>Nomor Sertifikat</strong></td>
	    <td align="center" valign="middle"><strong>Nama Peserta</strong></td>
		<td align="center" valign="middle"><strong>Jenis User (Pelaku Usaha/Pengawas)</strong></td>
	    <td align="center" valign="middle"><strong>Email</strong></td>
		<td align="center" valign="middle"><strong>Nama Perusahaan/Instansi</strong></td>
	    <td align="center" valign="middle"><strong>Judul Pelatihan</strong></td>
	    <td align="center" valign="middle"><strong>Jenis Pelatihan</strong></td>
	    <td align="center" valign="middle"><strong>Tanggal Terbit Sertifikat</strong></td>
	    <td align="center" valign="middle"><strong>Skor Pre Test</strong></td>
	    <td align="center" valign="middle"><strong>Skor Post Test</strong></td>
		<td align="center" valign="middle"><strong>Status Akun</strong></td>
	</tr>
	@foreach ($items as $key => $item)
		<tr>
			<td align="center" valign="middle">{{ $key+1 }}</td>
			<td align="center" valign="middle">{{ $item->certificate_number }}</td>
			<td align="center" valign="middle">{{ $item->user->name }}</td>
			<td align="center" valign="middle">{{ $item->user->type }}</td>
			<td align="center" valign="middle">{{ $item->user->email }}</td>
			<td align="center" valign="middle">{{ $item->user->company_name }}</td>
			<td align="center" valign="middle">{{ $item->course->title }}</td>
			<td align="center" valign="middle">{{ $item->course->type_label }}</td>
			<td align="center" valign="middle">{{ $item->feedback_at }}</td>
			<td align="center" valign="middle">{{ number_format($item->score_pre, 2) }}</td>
			<td align="center" valign="middle">{{ number_format($item->score_post, 2) }}</td>
			<td align="center" valign="middle">{{ $item->user->status }}</td>
		</tr>
	@endforeach
</table>