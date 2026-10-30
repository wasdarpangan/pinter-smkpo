<?php

namespace App\Http\Controllers;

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

    public function getEmployee(Request $request)
	{
		try {
			$auth = authenticateSiasn();
			if (($auth['status'] ?? null) == 'OK') {
				$curl = curl_init();
                $length = strlen($request->nip);

                if($length == 18){
                    curl_setopt_array($curl, array(
                        CURLOPT_URL => getUrlEndPoinSiasn().'gateway/api/v2/employee/'.$request->nip,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_ENCODING => '',
                        CURLOPT_MAXREDIRS => 10,
                        CURLOPT_CONNECTTIMEOUT => config('services.http.connect_timeout'),
                        CURLOPT_TIMEOUT => config('services.http.timeout'),
                        CURLOPT_FOLLOWLOCATION => true,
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
                        // Only the fields the registration form fills in are returned.
                        // Other SIASN personal data (date of birth, gender, education, ...)
                        // stays on the server; RegisterController re-verifies the NIP on submit.
                        $data['status'] = 'OK';
                        $data['message'] = null;
                        $data['name'] = $result['data']['namalengkap'];
                        $data['position'] = $result['data']['jabatan']['nama_jabatan'];
                        $data['email'] = $result['data']['email'];
                        $data['phone'] = null;
                        $data['nik'] = null;
                        $data['work_unit_name'] = $result['data']['satker']['satker_top_nama'];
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

    /**
     * WhatsApp indicator in the header. Only the connection state is returned;
     * the raw gateway response contains the device number key and stays on the server.
     */
    public function getDeviceStatus()
    {
        $result = self::fetchWatzapKeyStatus();
        $license = app(\App\Services\Settings\AppCredentials::class)->activeLicense($result);
        $isConnected = ($license['is_connected'] ?? false) === true;

        return response()->json(['connected' => $isConnected]);
    }

    // Raw Watzap "checking_key" response for the active API key (env, else Setting > Whatsapp).
    private static function fetchWatzapKeyStatus()
    {
        $apiKey = getWatzapApiKey();
        if (empty($apiKey)) {
            return null;
        }

        $url = getUrlEndPointWhatsapp().'/checking_key';
        $curl = curl_init();

        $datas = array(
            'api_key' => $apiKey
        );

        $payload = json_encode($datas);

        curl_setopt_array($curl, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            // Finite timeout: a hanging gateway must not block the header request forever.
            CURLOPT_TIMEOUT => 15,
            CURLOPT_FOLLOWLOCATION => true,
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
