<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Siasn\EmployeeLookup;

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

    /**
     * "Search" button of the Pengawas registration. Public (before login) and
     * limited per IP (throttle:siasn-lookup). Only the fields the form fills in
     * are returned, and the email only partly: RegisterController takes the full
     * address from SIASN again on submit, so the browser never needs it.
     */
    public function getEmployee(Request $request)
    {
        $nip = $request->input('nip');
        if (!EmployeeLookup::isValidNip($nip)) {
            return response()->json(['status' => 'ERROR', 'message' => 'NIP wajib 18 digit angka.']);
        }

        $result = app(EmployeeLookup::class)->find($nip);
        if ($result['status'] === 'OK') {
            $employee = $result['data'];

            return response()->json([
                'status' => 'OK',
                'message' => null,
                'name' => $employee['name'],
                'position' => $employee['position'],
                'email' => EmployeeLookup::maskEmail($employee['email']),
                'phone' => null,
                'nik' => null,
                'work_unit_name' => $employee['work_unit_name'],
            ]);
        }
        if ($result['error'] === EmployeeLookup::ERROR_NOT_FOUND) {
            return response()->json(['status' => 'ERROR', 'message' => 'NIP / NIK ('.$nip.') Tidak Ditemukan']);
        }

        abort(500);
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

    /**
     * Telegram check on the registration form (non-production OTP channel). Public,
     * so only the outcome is returned: the chat id and the chat title stay on the server.
     */
    public function getTelegram(Request $request)
    {
        $telegram = getTelegramUser();
        $ok = ($telegram['status'] ?? null) === 'OK';

        return response()->json([
            'status' => $ok ? 'OK' : 'ERROR',
            'message' => $ok ? null : 'Telegram Chat ID Tidak Valid!',
        ]);
    }
}
