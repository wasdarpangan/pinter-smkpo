<?php

use Carbon\Carbon;

function getTimeShort($time) {
    if ($time) {
        $result = substr($time, 0, 5);
        return $result;
    } else {
        return '-';
    }
}

function getIndonesianMonth($month, $full=true) {
    if ($full) {
        $months = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    } else {
        $months = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
    }
    return $months[(int) $month];
}

function IndonesianDate($date, $full=true) {
    if ($date) {
        $exp = explode('-', $date);
        $month = (int) $exp[1];
        $result = $exp[2] . ' ' . getIndonesianMonth($month, $full) . ' ' . $exp[0];

        return $result;
    } else {
        return '-';
    }
}

function IndonesianDateTime($datetime, $full=true) {
    if ($datetime) {
        $exp = explode(' ', $datetime);
        $date = explode('-', $exp[0]);
        $time = explode(':', $exp[1]);
        $month = (int) $date[1];

        $result = $date[2] . ' ' . getIndonesianMonth($month, $full) . ' ' . $date[0] . ' ' . $time[0] . ':' . $time[1];
        return $result;
    } else {
        return '-';
    }
}

function getTextSanitation($text) {
    return ($text) ? strip_tags(trim($text)) : null;
}

function getTypeLabelCourse($type=null) {
    switch ($type) {
        case 'One': $label = '1 Materi Pembelajaran'; break;
        case 'Many': $label = '> 1 Materi Pembelajaran'; break;
        default: $label = null; break;
    }     
    return $label;
}

function intervalTime($datetime) {
    $result = Carbon::parse($datetime)->diffForHumans();
    return $result;
}

function getDiffInDays($datetime1, $datetime2=null) {
    if (is_null($datetime2)) $datetime2 = Carbon::now();
    $result = Carbon::parse($datetime1)->diffInDays($datetime2);
    return $result;
}

function getIconFileType($type=null) {
    switch ($type) {
        case 'video': $icon = 'uil-play-circle'; break;
        case 'iframe': $icon = 'uil-play-circle'; break;
        case 'pdf': $icon = 'uil-file'; break;
        case 'ppt': $icon = 'uil-file'; break;
        case 'word': $icon = 'uil-file'; break;
        default: $icon = 'uil-file'; break;
    }
    return $icon;
}

function getIconFontAwesome($type){
    switch ($type) {
        case 'video': $icon = 'file-video'; break;
        case 'iframe': $icon = 'file-code'; break;
        case 'pdf': $icon = 'file-pdf'; break;
        case 'ppt': $icon = 'file-powerpoint'; break;
        case 'word': $icon = 'file-word'; break;
        default: $icon = 'lock'; break;
    }
    return $icon;
}

function getAlphabetFromNumber($number) {
    $number = intval($number);
    if ($number <= 0) {
        return '';
    }
    $alphabet = '';
    while($number != 0) {
        $p = ($number - 1) % 26;
        $number = intval(($number - $p) / 26);
        $alphabet = chr(65 + $p) . $alphabet;
    }
    return $alphabet;
}

function listMonth() {
    return array(
        '01' => 'Januari',
        '02' => 'Febuari',
        '03' => 'Maret',
        '04' => 'April',
        '05' => 'Mei',
        '06' => 'Juni',
        '07' => 'Juli',
        '08' => 'Agustus',
        '09' => 'September',
        '10' => 'Oktober',
        '11' => 'November',
        '12' => 'Desember'
    );
}

function getHourMinuteSecond($time=0) {
    $second = fmod($time, 60);
    $temp = ($time - $second) / 60;
    $minute = fmod($temp, 60);
    $hour = ($temp - $minute) / 60;
    if ($hour < 10) $hour = '0'.$hour;
    if ($minute < 10) $minute = '0'.$minute;
    if ($second < 10) $second = '0'.$second;
    return $hour.':'.$minute.':'.$second;
}

function magicBytes($file):bool
{
    if(!$handle = fopen($file, 'r')) return FALSE;
    if(!$readBytes = fread($handle, 4)) return FALSE;
    
    $readBytes = mb_strtoupper(bin2hex($readBytes));

    $search_tag = fread($handle, filesize($file));
    
    if (stripos($search_tag, "<?php") !== false) {
        return FALSE;
    }

    // FFD8FFE0 -- jpg,jpeg
    // 89504E47 -- png
    // 25504446 -- pdf
    // 66747970 -- mp4
    // 1A45DFA3 -- mkv
    // 504B0304 -- pptx
    // D0CF11E0 -- ppt
    // 504B0304 -- docx
    // D0CF11E0 -- doc

    if(in_array($readBytes,['FFD8FFE0','89504E47','25504446','66747970','1A45DFA3','504B0304','D0CF11E0'])){
        return true;
    }

    return FALSE;
}








