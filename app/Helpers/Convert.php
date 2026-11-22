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
    // Array input (e.g. ?q[]=x) would make trim()/strip_tags() throw.
    if (is_array($text) || is_object($text)) {
        return null;
    }
    return ($text) ? strip_tags(trim(str_replace('\'', '`', $text))) : null;
}

// Free-text search input. Only strings count (?q[]=x is treated as empty), and the
// text is kept as typed (apostrophes included): filters always bind it as a parameter.
function getSearchText($text, $max = 100) {
    if (!is_string($text)) {
        return null;
    }
    $text = trim(strip_tags($text));
    return ($text === '') ? null : mb_substr($text, 0, $max);
}

// LIKE/ILIKE pattern that matches $text literally anywhere in the column:
// %, _ and the escape character \ lose their wildcard meaning.
function getLikePattern($text) {
    return '%'.addcslashes((string) $text, '\\%_').'%';
}

// Page size from the request, limited to the options offered on the page.
function getPageLimit($value, array $allowed, $default = 10) {
    $value = filter_var($value, FILTER_VALIDATE_INT);
    return in_array($value, $allowed, true) ? $value : $default;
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

// Short "how long ago" label, like a social media feed: under 1 minute "Baru saja",
// under 1 hour "X menit lalu", under 24 hours "X jam lalu", 24-48 hours "1 hari lalu",
// older: the date ("12 Nov 2026"). A time in the future (clock skew) counts as "Baru saja".
function shortRelativeTime($datetime, $now = null) {
    if (!$datetime) {
        return '';
    }
    $time = Carbon::parse($datetime);
    $now = $now ? Carbon::parse($now) : Carbon::now();
    $seconds = $now->getTimestamp() - $time->getTimestamp();

    if ($seconds < 60) {
        return 'Baru saja';
    }
    if ($seconds < 3600) {
        return intdiv($seconds, 60).' menit lalu';
    }
    if ($seconds < 86400) {
        return intdiv($seconds, 3600).' jam lalu';
    }
    if ($seconds < 2 * 86400) {
        return '1 hari lalu';
    }

    return $time->format('j').' '.getIndonesianMonth($time->format('n'), false).' '.$time->format('Y');
}

function getDiffInDays($datetime1, $datetime2=null) {
    if (is_null($datetime2)) $datetime2 = Carbon::now();
    // Whole days, always positive: Carbon 3 returns a signed float.
    $result = (int) Carbon::parse($datetime1)->diffInDays($datetime2, true);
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

function cleanWordHTML($input) {
    // Hapus tag <style> dan kontennya
    $output = preg_replace('/<style[^>]*?>.*?<\/style>/is', '', $input);
    
    // Hapus atribut yang tidak diperlukan seperti style, class, dan lainnya
    $output = preg_replace('/\s*style="[^"]*"/i', '', $output);
    $output = preg_replace('/\s*class="[^"]*"/i', '', $output);
    $output = preg_replace('/\s*mso-[^:]+:[^;"]+;?/i', '', $output);
    $output = preg_replace('/\s*align="[^"]*"/i', '', $output);
    $output = preg_replace('/\s*valign="[^"]*"/i', '', $output);
    
    // Hapus tag yang tidak diperlukan
    $output = preg_replace('/<\/?span[^>]*>/i', '', $output);
    $output = preg_replace('/<\/?div[^>]*>/i', '', $output);
    $output = preg_replace('/<\/?o:p[^>]*>/i', '', $output);
    
    // Hapus komentar
    $output = preg_replace('/<!--[^>]*-->/', '', $output);
    
    // Hapus tag <p> kosong
    $output = preg_replace('/<p[^>]*><\/p>/i', '', $output);
    
    return $output;
}

function scanFileForBackdoors($filePath) {
    $content = file_get_contents($filePath);

    $phpKeywords = [
        '<?php','eval(', 'system(', 'exec(', 'shell_exec(', 'passthru(', 'base64_decode(', 'assert(', 
        'include(', 'require(', 'preg_replace(/e', 'create_function(', 'file_get_contents(', 
        'file_put_contents(','phpinfo','shell_exec','exec'
    ];

    $jsKeywords = [
        'eval(', 'document.write(', 'setTimeout(', 'setInterval(', 'Function(', 
        'XMLHttpRequest(', 'fetch(', 'jQuery.ajax(', 'atob(', 'btoa(', 'window.location =', 
        'document.cookie =', 'app.alert', 'alert(','document.ready(','JavaScript'
    ];

    $foundKeywords = [];

    foreach ($phpKeywords as $keyword) {
        if (stripos($content, $keyword) !== false) {
            $foundKeywords[] = $keyword;
        }
    }

    foreach ($jsKeywords as $keyword) {
        if (stripos($content, $keyword) !== false) {
            $foundKeywords[] = $keyword;
        }
    }

    if (!empty($foundKeywords)) {
        foreach ($foundKeywords as $keyword) {
            return true;
        }
    }

    return false;
}

function getSizeMb($fileSizeInBytes=0) {
    return $fileSizeInBytes / (1024 * 1024);
}






