<?php

function isSuperAdmin() {
    if (session('role') == 'Super Admin') {
        return true;
    } else {
        return false;
    }
}

function isAdmin() {
    if (session('role') == 'Super Admin' || session('role') == 'Admin') {
        return true;
    } else {
        return false;
    }
}

function isParticipant() {
    if (session('role') == 'Peserta') {
        return true;
    } else {
        return false;
    }
}