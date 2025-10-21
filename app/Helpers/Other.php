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
    $url = getUrlEndPointWhatsapp().'/api/device/info?token='.getTokenWhatsapp();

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

function getWhatsapp($phone_number) {
    try {
        $connect_wa = getStatusDevice();
        if ($connect_wa['data']['status'] == 'connected') {
            $token = $connect_wa['data']['token'];
            $url = getUrlEndPointWhatsappPhone().'/check-phone-number?phones='.$phone_number;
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
                CURLOPT_HTTPHEADER => array(
                    'Authorization: '.$token,
                    'url: '.getUrlEndPointWhatsapp()
                ),
            ));
            $response = curl_exec($curl);
            curl_close($curl);
            $result = json_decode($response, true);

            if ($result['status'] == 'success') {
                $data['status'] = 'OK';
                $data['message'] = null;
                $data['phone'] = $result['data'][0]['phone'];
                $data['status_wa'] = $result['data'][0]['status'];
                $data['pushName'] = $result['data'][0]['pushName'];
            } else {
                $data['status'] = 'ERROR';
                $data['message'] = 'Number Not Found!';
            }

            return $data;
        } else {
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
    $url = getUrlEndPointWhatsapp().'/api/send-message';

    $payload = array(
        'phone' => $phone_number,
        'message' => $message,
    );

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
            'Authorization: '.$token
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