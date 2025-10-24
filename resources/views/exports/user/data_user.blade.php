<table>
	<tr>
		<td colspan="15">Data Tiket Pelaporan</td>
	</tr>
	<tr>
		<td colspan="15">per {{ date('Y-m-d H:i:s') }} WIB</td>
	</tr>
	<tr>
		<td></td>
	</tr>
	<tr>
	    <td align="center" valign="middle"><strong>No</strong></td>
	    <td align="center" valign="middle"><strong>Email</strong></td>
	    <td align="center" valign="middle"><strong>Email Terverifikasi</strong></td>
	    <td align="center" valign="middle"><strong>Nama Pengguna</strong></td>
	    <td align="center" valign="middle"><strong>NIK</strong></td>
	    <td align="center" valign="middle"><strong>No WA</strong></td>
	    <td align="center" valign="middle"><strong>No WA Terverifikasi</strong></td>
	    <td align="center" valign="middle"><strong>Alamat</strong></td>
	    <td align="center" valign="middle"><strong>Tipe</strong></td>
	    <td align="center" valign="middle"><strong>Tipe Pelaku Usaha</strong></td>
	    <td align="center" valign="middle"><strong>Perusahaan</strong></td>
	    <td align="center" valign="middle"><strong>Jabatan</strong></td>
	    <td align="center" valign="middle"><strong>Surat Penugasan</strong></td>
	    <td align="center" valign="middle"><strong>Last Login</strong></td>
	    <td align="center" valign="middle"><strong>Status</strong></td>
	</tr>
	@foreach ($items as $key => $item)
		<tr>
			<td align="center" valign="middle">{{ $key+1 }}</td>
			<td align="center" valign="middle">{{ $item->email }}</td>
			<td align="center" valign="middle">{{ $item->email_verified_at }}</td>
			<td align="center" valign="middle">{{ $item->name }}</td>
			<td align="center" valign="middle">{{ $item->nik }}</td>
			<td align="center" valign="middle">{{ $item->phone_number }}</td>
			<td align="center" valign="middle">{{ $item->phone_number_verified_at }}</td>
			<td align="center" valign="middle">{{ $item->address }}</td>
			<td align="center" valign="middle">{{ $item->type }}</td>
			<td align="center" valign="middle">{{ $item->type_detail }}</td>
			<td align="center" valign="middle">{{ $item->company_name }}</td>
			<td align="center" valign="middle">{{ $item->position }}</td>
			<td align="center" valign="middle">
				@if ($item->file_letter_assignment)
					{{ url('storage/'.$item->file_letter_assignment) }}
				@endif
			</td>
			<td align="center" valign="middle">{{ $item->last_login_at }}</td>
			<td align="center" valign="middle">{{ $item->status }}</td>
		</tr>
	@endforeach
</table>