<?php
use App\Models\LogActivity as LogActivityModel;
use App\Models\CourseUser;
use App\Models\Apps;


function getConfApps() {
    return Apps::first();
}

function getUrlEndPoinSiasn(){
    return rtrim(config('siasn.base_url') ?? '', '/') . '/';
}

/**
 * Logs in to the SIASN gateway with the application's service account.
 * Used by the registration NIP lookup (ApiController) and the server-side
 * re-check on submit (RegisterController).
 *
 * Credentials travel in the JSON request body, never in the URL, so they do not
 * end up in web server, proxy or gateway access logs. Redirects are not followed
 * so the body (with the password) is never re-sent to another host.
 *
 * @return array|null Decoded response (status, access_token) or null when unreachable.
 */
function authenticateSiasn() {
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => getUrlEndPoinSiasn().'gateway/api/v2/auth/login',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => json_encode([
            'username' => config('siasn.username'),
            'password' => config('siasn.password'),
        ]),
        CURLOPT_HTTPHEADER => array(
            'Accept: application/json',
            'Content-Type: application/json',
        ),
    ));

    $response = curl_exec($curl);
    curl_close($curl);

    if ($response === false) {
        return null;
    }

    return json_decode($response, true);
}

function getDeviceIdWhatsapp() {
    return config('whatsapp.device_id');
}

function getTokenWhatsapp() {
    return config('whatsapp.token');
}

function getUrlEndPointWhatsapp() {
    // wablast
    //return 'https://solo.wablas.com';
    // watzap
    return 'https://api.watzap.id/v1/';
}

function getUrlEndPointWhatsappPhone() {
    // wablast
    return 'https://phone.wablas.com';
}

function getTelegramBotToken() {
    return config('services.telegram.bot_token', '');
}

function getTelegramChatId() {
    return config('services.telegram.chat_id', '');
}

function isTelegramConfigured() {
    // `!empty()` on purpose: TELEGRAM_CHAT_ID=null / empty must mean "not configured",
    // otherwise non-production picks Telegram and every send fails.
    return !empty(getTelegramBotToken()) && !empty(getTelegramChatId());
}

function getTelegramApiUrl() {
    return 'https://api.telegram.org/bot' . getTelegramBotToken();
}

function getPhoneNumberTesting() {
    return '089612594997';
}

function getListSkalaRating() {
    return ['1' => 'Sangat Buruk', '2' => 'Buruk', '3' => 'Cukup', '4' => 'Baik', '5' => 'Sangat Baik'];
}

function getListPelakuUsaha(){
    return ['Gudang Distributor'=>'Gudang Distributor','Gudang Importir'=>'Gudang Importir','Grosir'=>'Grosir','Minimarket'=>'Minimarket','Supermarket'=>'Supermarket','Hipermarket'=>'Hipermarket','Ritel Tradisional'=>'Ritel Tradisional','Pengelola Pasar'=>'Pengelola Pasar'];
}

function addToLog($subject, $userId = null)
{
    $log = [];
    $log['subject'] = $subject;
    // Without the query string: filter URLs can carry NIK/email.
    $log['url'] = Request::url();
    $log['method'] = Request::method();
    $log['ip'] = Request::ip();
    $log['agent'] = Request::header('user-agent');
    $log['user_id'] = $userId ?? (session('id') ? session('id') : null);
    // During "login sebagai" the admin behind the session is the real actor.
    if (session()->has('admin_id') && session()->has('impersonation_token')) {
        $log['admin_id'] = session('admin_id');
    }
    LogActivityModel::create($log);
}


function logActivityLists()
{
    return LogActivityModel::latest()->get();
}

function rateCourse($uuid,$text = false){
    $data = CourseUser::where('course_id',$uuid)->whereRaw("deleted_at is null and feedback is not null");
    $total_data = $data->count();
    $total_poin = $data->selectRaw("sum(rating) as poin")->first();
    if(!empty($text)){
        return !empty($total_data) ? number_format($total_poin->poin/$total_data,2) : '';
    }else{
        return !empty($total_data) ? '<div class="crse_reviews"><i class="uil uil-star"></i>'.number_format($total_poin->poin/$total_data,2).'</div>' : '';
    }
}

function rateCourseProgres($uuid,$rate_poin = 0){
    $data = CourseUser::where('course_id',$uuid)->whereRaw("deleted_at is null and feedback is not null");
    $total_data = $data->count();

    // cara lama ini menyebabkan ada rating 3 tapi tidak ter-count di section "Timbal Balik Peserta" karena angkanya gak masuk rentang mana pun
    // $rate_1 = CourseUser::where('course_id',$uuid)->whereRaw("deleted_at is null and feedback is not null and (rating > 0 and rating <= 1) ")->count();
    // $rate_2 = CourseUser::where('course_id',$uuid)->whereRaw("deleted_at is null and feedback is not null and (rating > 1 and rating <= 2) ")->count();
    // $rate_3 = CourseUser::where('course_id',$uuid)->whereRaw("deleted_at is null and feedback is not null and (rating > 2 and rating <= 3) ")->count();
    // $rate_4 = CourseUser::where('course_id',$uuid)->whereRaw("deleted_at is null and feedback is not null and (rating > 3 and rating <= 4) ")->count();
    // $rate_5 = CourseUser::where('course_id',$uuid)->whereRaw("deleted_at is null and feedback is not null and (rating > 4 and rating <= 5) ")->count();
    // if($rate_poin == 1){
    //     return (!empty($rate_1) ? ($rate_1/$total_data)*100 : 0);
    // }else if($rate_poin ==2){
    //     return (!empty($rate_2) ? ($rate_2/$total_data)*100 : 0);
    // }else if($rate_poin == 3){
    //     return (!empty($rate_3) ? ($rate_3/$total_data)*100 : 0);
    // }else if($rate_poin == 4){
    //     return (!empty($rate_4) ? ($rate_4/$total_data)*100 : 0);
    // }else if($rate_poin == 5){
    //     return (!empty($rate_5) ? ($rate_5/$total_data)*100 : 0);
    // }else {
    //     return 0;
    // }

    // Standardize buckets using FLOOR so decimals like 3.2 count as 3-star (aligns with data-rating and star rendering)
    $rate_1 = CourseUser::where('course_id',$uuid)->whereRaw("deleted_at is null and feedback is not null and FLOOR(rating) = 1")->count();
    $rate_2 = CourseUser::where('course_id',$uuid)->whereRaw("deleted_at is null and feedback is not null and FLOOR(rating) = 2")->count();
    $rate_3 = CourseUser::where('course_id',$uuid)->whereRaw("deleted_at is null and feedback is not null and FLOOR(rating) = 3")->count();
    $rate_4 = CourseUser::where('course_id',$uuid)->whereRaw("deleted_at is null and feedback is not null and FLOOR(rating) = 4")->count();
    $rate_5 = CourseUser::where('course_id',$uuid)->whereRaw("deleted_at is null and feedback is not null and FLOOR(rating) = 5")->count();

    if ($total_data === 0) {
        return 0;
    }

    if($rate_poin == 1){
        return ($rate_1/$total_data)*100;
    }else if($rate_poin ==2){
        return ($rate_2/$total_data)*100;
    }else if($rate_poin == 3){
        return ($rate_3/$total_data)*100;
    }else if($rate_poin == 4){
        return ($rate_4/$total_data)*100;
    }else if($rate_poin == 5){
        return ($rate_5/$total_data)*100;
    }else {
        return 0;
    }
}

function userRateCourse($uuid){
    $data = CourseUser::where('course_id',$uuid)->whereRaw("deleted_at is null and feedback is not null");
    $total_data = $data->count();

    return $total_data;
}

function userCourse($uuid,$type){
    if($type == 'course'){
        $data = CourseUser::where('user_id',$uuid)->whereRaw("deleted_at is null");
    }else{
        $data = CourseUser::where('user_id',$uuid)->whereRaw("deleted_at is null and feedback is not null");
    }

    $total_data = $data->count();

    return $total_data;
}

function countCourseUser($uuid,$type = null){
    if($type == 'review'){
        $data = CourseUser::where('course_id',$uuid)->whereRaw("deleted_at is null and feedback is not null");
    }else{
        $data = CourseUser::where('course_id',$uuid)->whereRaw("deleted_at is null");
    }

    $total_data = $data->count();

    return $total_data;
}

function actionWithCourse($uuid){
    $data = CourseUser::where('course_id',$uuid)->where('user_id',session('id'))->first();

    if(!empty($data)){
        if($data->certificate_number){
            return '<span onclick="location.href=\''.url('mycourse/certificate?id='.$data->id).'\'"><i class="uil uil-download-alt"></i> Sertifikat</span>';
        }else{
            return '<span onclick="location.href=\''.url('course/add?id='.getEncryptId($uuid)).'\'"><i class="uil uil-arrow-circle-right"></i> Lanjutkan</span>';
        }        
    }else{
        return '<span onclick="location.href=\''.url('course/add?id='.getEncryptId($uuid)).'\'"><i class="uil uil-arrow-circle-right"></i> Mulai</span>';
    }
}

function valueRate($value){
    if(!empty($value)){
        // $rate = round($value);
        // Use floor to align star rendering with integer buckets (data-rating)
        $rate = (int) floor($value);
        if ($rate < 0) { $rate = 0; }
        if ($rate > 5) { $rate = 5; }
        for ($x = 0; $x < $rate; $x++) {
            echo '<span class="rating-star full-star"></span>';
        }
        for ($x = 0; $x < 5-$rate; $x++) {
            echo '<span class="rating-star empty-star"></span>';
        }
    }else{
        echo '<span class="rating-star empty-star"></span>';
    }
}

function nameSecret($full_name) {
    $name_fragments = explode(" ", trim($full_name));

    $result = "";
    foreach ($name_fragments as $fragment) {
        if ($fragment === "") continue; // skip empty strings

        if (strlen($result) !== 0) {
            $result .= " ";
        }

        $result .= $fragment[0];
        $result .= str_repeat("*", strlen($fragment) - 1);
    }

    return $result;
}

function sumTotalLearnByGroupUser($id,$type,$year = null){
    // Bound parameter: DB::raw() can no longer be passed to DB::select() since
    // Laravel 10, and the id must never be concatenated into the SQL.
    $model = DB::select(" select *,(avg_post-avg_pre) as enhancement from (
            select count( * ) as total,sum( score_pre ) as pre,sum( score_pre ) / count( * ) as avg_pre,sum( score_post ) as post,sum( score_post ) / count( * ) as avg_post 
            from course_users where status='Selesai' and course_id=?
            group by course_id
            )t", [(string) $id]);

    if($type == 'total'){
        return !empty($model[0]->total) ? $model[0]->total : '';
    }else if($type == 'avgpre'){
        return !empty($model[0]->avg_pre) ? $model[0]->avg_pre : 0;
    }else if($type == 'avgpost'){
        return !empty($model[0]->avg_post) ? $model[0]->avg_post : 0;
    }else if($type == 'peningkatan'){
        return !empty($model[0]->enhancement) ? $model[0]->enhancement : 0;
    }else{
        return '';
    }
}
