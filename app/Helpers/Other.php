<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Faker\Factory as Faker;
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

function getTextDummy($length=100) {
    $result = null;
    if (env('APP_ENV') == 'local') {
        $result = Faker::create()->text($length);
    }
    return $result;
}

function getNumberDummy($min=0, $max=100) {
    $result = null;
    if (env('APP_ENV') == 'local') {
        $result = Faker::create()->numberBetween($min, $max);
    }
    return $result;
}

function getProfilePhotoPath($data = null) {
    if($data){
        if (is_null($data->profile_photo_path)) {
            return 'https://ui-avatars.com/api/?background=004282&color=ffffff&size=48&name='.$data->name;
        } else {
            return url('storage/profile/'.$data->profile_photo_path);
        }
    }else{
        if (is_null(session('profile_photo_path'))) {
            return 'https://ui-avatars.com/api/?background=004282&color=ffffff&size=48&name='.session('name');
        } else {
            return url('storage/profile/'.session('profile_photo_path'));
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
    if (env('APP_ENV') == 'local') {
        $development = true;
    }
    return $development;
}

function isNotProduction() {
    $not_production = false;
    if (env('APP_ENV') != 'production') {
        $not_production = true;
    }
    return $not_production;
}

function getStatusDevice() {
    $url = getUrlEndPointWhatsapp().'/checking_key?token='.getTokenWhatsapp();

    $curl = curl_init();
    $datas = array(
        'api_key' => API_KEY_WATZAP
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

function getWhatsapp($phone_number) {
    try {
        $connect_wa = getStatusDevice();
        if(!empty($connect_wa['data']['licenses_key'][0])){
            if($connect_wa['data']['licenses_key'][0]['is_connected'] == true){
                $url = getUrlEndPointWhatsapp().'/validate_number';
                $curl = curl_init();
                
                $datas = array(
                    'api_key' => API_KEY_WATZAP,
                    'number_key'=>$connect_wa['data']['licenses_key'][0]['key'],
                    'phone_no'=>$phone_number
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

function sendMessageWa($token, $phone_number, $message) {
    $curl = curl_init();    
    $url = getUrlEndPointWhatsapp().'/send_message';
    $apps = getConfApps();

    $datas = array(
        'api_key'=>$apps->api_key_watzap,
        'number_key'=>$apps->number_key_watzap,
        'wait_until_send'=>1,
        'phone_no' => $phone_number,
        'message' => $message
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

function getAverageTimeCourse($start_time, $end_time) {
    $start = new Carbon($start_time);
    $end = new Carbon($end_time);
    $result = $start->diffInHours($end) . ':' . $start->diff($end)->format('%I:%S');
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
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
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
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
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
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => false,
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