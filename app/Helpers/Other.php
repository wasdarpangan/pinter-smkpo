<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

function getEncryptId($uuid) {
    $text = Str::uuid()->toString().'-2qjCSYbvf53W-'.$uuid.'-2qjCSYbvf53W-'.Str::uuid()->toString();
    return base64_encode($text);
}

function getDecryptId($encode_uuid) {
    $decode = base64_decode($encode_uuid);
    $exp = explode('-2qjCSYbvf53W-', $decode);
    return $exp[1];
}

// Seperti getDecryptId, tetapi mengembalikan null untuk id yang rusak/bukan hasil getEncryptId.
function getDecryptIdOrNull($encode_uuid) {
    if (!is_string($encode_uuid)) {
        return null;
    }
    $decode = base64_decode($encode_uuid, true);
    if ($decode === false) {
        return null;
    }
    $exp = explode('-2qjCSYbvf53W-', $decode);
    return (count($exp) === 3) ? $exp[1] : null;
}

function getProfilePhotoPath($data = null) {
    if($data){
        if (is_null($data->profile_photo_path)) {
            return 'https://ui-avatars.com/api/?background=004282&color=ffffff&size=48&name='.$data->name;
        } else {
            return route('file.profile_photo', ['filename' => $data->profile_photo_path]);
        }
    }else{
        if (is_null(session('profile_photo_path'))) {
            return 'https://ui-avatars.com/api/?background=004282&color=ffffff&size=48&name='.session('name');
        } else {
            return route('file.profile_photo', ['filename' => session('profile_photo_path')]);
        }
    }
}

function getValueDivision($numerator=0, $denominator=0) {
    if ($denominator > 0) {
        return ($numerator / $denominator);
    } else {
        return ($numerator / 1);
    }
}

function isDevelopment() {
    $development = false;
    if (config('app.env') == 'local') {
        $development = true;
    }
    return $development;
}

/**
 * Environments that are explicitly NOT production. Anything else - including a
 * typo such as "prod" or an empty APP_ENV - is treated as production, so the
 * development-only Telegram channel can never receive real participants' OTP.
 * Read through config() so the value survives `php artisan config:cache`.
 */
function isProductionEnvironment() {
    return !in_array((string) config('app.env'), ['local', 'development', 'staging', 'testing'], true);
}

function isNotProduction() {
    return !isProductionEnvironment();
}

/**
 * Channel used to deliver OTP, or null when none is configured:
 *
 * - production:                        WhatsApp
 * - non-production, Telegram creds:    Telegram
 * - non-production, no Telegram creds: null (rejected by the caller) - WhatsApp
 *                                      quota is reserved for production
 */
function getOtpChannel() {
    if (isProductionEnvironment()) {
        return 'whatsapp';
    }

    if (isTelegramConfigured()) {
        return 'telegram';
    }

    return null;
}

/**
 * Request input for redirect()->withInput(): secrets are never flashed back to
 * the session file. Laravel applies $dontFlash (app/Exceptions/Handler.php) only
 * to validation exceptions, not to explicit withInput() calls.
 */
function getSafeInput($request) {
    return $request->except(['password', 'password_confirmation', 'otp']);
}

/**
 * Phone number for logs and notifications: only the last 4 digits stay visible.
 */
/**
 * Email for display: only the first character and the domain stay visible
 * (budi@example.com -> b***@example.com).
 */
function maskEmail($email) {
    $email = (string) $email;
    $at = strpos($email, '@');

    if ($at === false || $at < 1) {
        return maskPhoneNumber($email);
    }

    return substr($email, 0, 1).'***@'.substr($email, $at + 1);
}

function maskPhoneNumber($phoneNumber) {
    $phoneNumber = (string) $phoneNumber;
    $visibleDigits = 4;
    $phoneLength = strlen($phoneNumber);

    if ($phoneLength <= $visibleDigits) {
        return $phoneNumber;
    }

    return str_repeat('*', $phoneLength - $visibleDigits).substr($phoneNumber, -$visibleDigits);
}

// WatZap API key yang aktif: WATZAP_API_KEY, atau dari Pengaturan Whatsapp bila env kosong.
function getWatzapApiKey() {
    return app(\App\Services\Settings\AppCredentials::class)->watzap(false)['api_key'] ?? null;
}

function getStatusDevice($apiKey = null) {
    $url = getUrlEndPointWhatsapp().'/checking_key?token='.getTokenWhatsapp();

    $curl = curl_init();
    $datas = array(
        'api_key' => $apiKey ?? getWatzapApiKey()
    );

    $payload = json_encode($datas);

    curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_CONNECTTIMEOUT => config('services.http.connect_timeout'),
        CURLOPT_TIMEOUT => config('services.http.timeout'),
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

function getWhatsapp($phone_number) {
    try {
        // Nomor yang dicek sama dengan nomor pengirim OTP (lihat AppCredentials::activeLicense).
        $credentials = app(\App\Services\Settings\AppCredentials::class);
        $active = $credentials->watzap(false);
        $apiKey = $active['api_key'] ?? null;
        $connect_wa = $credentials->checkingKey($apiKey);
        $license = $credentials->activeLicense($connect_wa, $active);
        if(!empty($license)){
            if(($license['is_connected'] ?? false) == true){
                $url = getUrlEndPointWhatsapp().'/validate_number';
                $curl = curl_init();
                
                $datas = array(
                    'api_key' => $apiKey,
                    'number_key'=>$license['key'],
                    'phone_no'=>$phone_number
                );
        
                $payload = json_encode($datas);
        
                curl_setopt_array($curl, array(
                    CURLOPT_URL => $url,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_CONNECTTIMEOUT => config('services.http.connect_timeout'),
                    CURLOPT_TIMEOUT => config('services.http.timeout'),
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

                if($result['status']==200){
                    $data['status'] = 'OK';
                    $data['message'] = null;
                    $data['phone'] = $phone_number;
                    $data['status_wa'] = 'Active';
                    $data['pushName'] = '-';
                }else{
                    $data['status'] = 'ERROR';
                    $data['message'] = 'Number Not Found!';
                }

                return $data;
            }else{
                $data['status'] = 'ERROR';
                $data['message'] = 'Whatsapp Disconnect';

                return $data;
            }
            
        }else{
            $data['status'] = 'ERROR';
            $data['message'] = 'Whatsapp Disconnect';

            return $data;
        }

    } catch (Exception $e) {
        abort(500);
    }
}

// Body of WatZap send_message: api_key dan number_key selalu dari sumber yang sama (env atau Pengaturan Whatsapp).
function getWatzapSendMessagePayload($phone_number, $message) {
    $credentials = app(\App\Services\Settings\AppCredentials::class)->watzap();

    return array(
        'api_key'=>$credentials['api_key'] ?? null,
        'number_key'=>$credentials['number_key'] ?? null,
        'wait_until_send'=>1,
        'phone_no' => $phone_number,
        'message' => $message
    );
}

function sendMessageWa($token, $phone_number, $message) {
    $curl = curl_init();
    $url = getUrlEndPointWhatsapp().'/send_message';

    $payload = json_encode(getWatzapSendMessagePayload($phone_number, $message));

    curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_CONNECTTIMEOUT => config('services.http.connect_timeout'),
        CURLOPT_TIMEOUT => config('services.http.timeout'),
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

function getAverageTimeCourse($start_time, $end_time) {
    $start = new Carbon($start_time);
    $end = new Carbon($end_time);
    // Whole hours, always positive: Carbon 3 returns a signed float.
    $result = (int) $start->diffInHours($end, true) . ':' . $start->diff($end)->format('%I:%S');
    return $result;
}


function getTelegramStatus() {
    $url = getTelegramApiUrl() . '/getMe';

    $curl = curl_init();

    curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_CONNECTTIMEOUT => config('services.http.connect_timeout'),
        CURLOPT_TIMEOUT => config('services.http.timeout'),
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'GET',
    ));

    $response = curl_exec($curl);
    curl_close($curl);

    $result = json_decode($response, true);
    return $result;
}

function sendTelegramMessage($message) {
    $url = getTelegramApiUrl() . '/sendMessage';

    $payload = array(
        'chat_id' => getTelegramChatId(),
        'text' => $message,
        'parse_mode' => 'None'
    );

    $curl = curl_init();

    curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_CONNECTTIMEOUT => config('services.http.connect_timeout'),
        CURLOPT_TIMEOUT => config('services.http.timeout'),
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json'
        ),
    ));

    $response = curl_exec($curl);
    curl_close($curl);

    $result = json_decode($response, true);
    return $result;
}

function getTelegramUser() {
    $url = getTelegramApiUrl() . '/getChat?chat_id=' . getTelegramChatId();

    $curl = curl_init();

    curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_CONNECTTIMEOUT => config('services.http.connect_timeout'),
        CURLOPT_TIMEOUT => config('services.http.timeout'),
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'GET',
    ));

    $response = curl_exec($curl);
    curl_close($curl);

    $result = json_decode($response, true);

    if (isset($result['ok']) && $result['ok'] === true) {
        return [
            'status' => 'OK',
            'message' => null,
            'chat_id' => getTelegramChatId(),
            'title' => $result['result']['title'] ?? ($result['result']['first_name'] ?? 'Unknown'),
        ];
    } else {
        return [
            'status' => 'ERROR',
            'message' => 'Telegram Chat ID Tidak Valid!',
        ];
    }
}
// Batas upload efektif per titik upload (lihat App\Services\Upload\UploadPolicy).
function uploadPolicy(): \App\Services\Upload\UploadPolicy {
    return app(\App\Services\Upload\UploadPolicy::class);
}
// Hapus file upload yang tidak lagi dipakai (file lama setelah data tersimpan,
// atau file baru setelah penyimpanan gagal). Kegagalan hapus hanya dilaporkan ke
// log dan tidak mengubah hasil request.
function discardStoredFile(?string $path, callable $delete): void {
    if ($path === null || $path === '') {
        return;
    }
    try {
        $delete($path);
    } catch (\Throwable $e) {
        report($e);
    }
}
