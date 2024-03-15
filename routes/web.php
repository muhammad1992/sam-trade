<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $user = auth()->user();
    if ($user && $user->hasAnyRole(['admin', 'superadmin', 'director', 'comparator'])) {
        return redirect('/admin');
    }else{
        return redirect('/admin');
    }
//    else if ($user && $user->role_id == User::DEPARTMENT_ROLE) {
//        return redirect('department');
//    } else {
//        return redirect('/comparator');
//    }
});
