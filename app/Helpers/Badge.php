<?php

function getActiveMenu($segment, $values) {
    if (in_array(request()->segment($segment), $values)) {
        return 'menu--subitens__opened';
    } else {
        return '';
    }    
}