<?php

namespace App\Http\Controllers;

use App\Models\Apps;
use Illuminate\Http\Request;

class ApiController extends Controller
{
    public function getWhatsapp(Request $request)
    {
        try {
            $wa = getWhatsapp(getTextSanitation($request->number));
            
            return $wa;
            
        } catch (\Exception $e) {
            abort(500);
        }
    }

    private function authSiasn()
	{
		$curl = curl_init();

		curl_setopt_array($curl, array(
            CURLOPT_URL => getUrlEndPoinSiasn().'gateway/api/v2/auth/login?username=199410072019031004&password=Amhar94',
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => '',
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => 0,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_SSL_VERIFYPEER => false,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_CUSTOMREQUEST => 'POST',
			CURLOPT_HTTPHEADER => array(
				'Accept: application/json'
			),
		));

		$response = curl_exec($curl);

		curl_close($curl);

		$result = json_decode($response, true);
		return $result;
	}

    public function getEmployee(Request $request)
	{
		try {
			$auth = $this->authSiasn();
			if ($auth['status'] == 'OK') {
				$curl = curl_init();
                $length = strlen($request->nip);

                if($length == 18){
                    curl_setopt_array($curl, array(
                        CURLOPT_URL => getUrlEndPoinSiasn().'gateway/api/v2/employee/'.$request->nip,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_ENCODING => '',
                        CURLOPT_MAXREDIRS => 10,
                        CURLOPT_TIMEOUT => 0,
                        CURLOPT_FOLLOWLOCATION => true,
                        CURLOPT_SSL_VERIFYPEER => false,
                        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                        CURLOPT_CUSTOMREQUEST => 'GET',
                        CURLOPT_HTTPHEADER => array(
                            'Accept: application/json',
                            'Authorization: Bearer '.$auth['access_token']
                        ),
                    ));

                    $response = curl_exec($curl);
                    curl_close($curl);

                    $result = json_decode($response, true);
                    
                    if (array_key_exists('nip', $result['data'])) {
                        $data['status'] = 'OK';
                        $data['message'] = null;
                        $data['nip'] = $result['data']['nip'];
                        $data['name'] = $result['data']['namalengkap'];
                        $data['position'] = $result['data']['jabatan']['nama_jabatan'];
                        $data['institute'] = $result['data']['satker']['satker_top_nama'];
                        $data['phone'] = null;
                        $data['email'] = $result['data']['email'];
                        $data['nik'] = null;
                        $data['gender'] = $result['data']['jenis_kelamin'] == 'Laki-Laki' ? 1 : 2;
                        $data['date_of_birth'] = $result['data']['tgl_lahir'];
                        $data['last_education'] = @$result['data']['pendidikan']['jenjang'];
                        $data['profession'] = 'Badan POM';
                        $data['work_unit_id'] = $result['data']['satker']['satker_top_id'];
                        $data['work_unit_name'] = $result['data']['satker']['satker_top_nama'];
                        $data['source'] = 'SIASN';
                    } else {
                        $data['status'] = 'ERROR';
                        $data['message'] = 'NIP / NIK ('.$request->nip.') Tidak Ditemukan';
                    }
                }

				return $data;
			} else {
				abort(500);
			}
		} catch (\Exception $e) {
			abort(500);
		}
	}

    public static function getStatuDevice()
    {
        $conf = Apps::first();

        $url = getUrlEndPointWhatsapp().'/checking_key';
        $curl = curl_init();

        $datas = array(
            'api_key' => $conf->api_key_watzap
        );

        $payload = json_encode($datas);

        curl_setopt_array($curl, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json'
            ),
        ));

        $response = curl_exec($curl);

        curl_close($curl);

        $result = json_decode($response, true);

        return $result;
    }

    public function getTelegram(Request $request)
    {
        $telegram = getTelegramUser();

        return response()->json($telegram);
    }
}
