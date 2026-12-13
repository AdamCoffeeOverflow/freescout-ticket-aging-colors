<?php

use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['web', 'auth'],
    'prefix'     => \Helper::getSubdirectory(),
    'namespace'  => 'Modules\AdamTicketAgingColors\Http\Controllers'
], function () {
    Route::get('/ticket-aging-colors/global-settings', ['uses' => 'MailboxSettingsController@editGlobal', 'middleware' => ['roles'], 'roles' => ['admin']])
        ->name('adamticketagingcolors.global.settings');
    Route::post('/ticket-aging-colors/global-settings', ['uses' => 'MailboxSettingsController@saveGlobal', 'middleware' => ['roles'], 'roles' => ['admin']])
        ->name('adamticketagingcolors.global.settings.save');

    // Use mailbox settings namespace to avoid conflict with core /mailbox/{id}/{folder_id} route.
    Route::get('/mailbox/settings/{id}/ticket-aging-colors', 'MailboxSettingsController@edit')
        ->name('adamticketagingcolors.mailboxes.settings');

    Route::post('/mailbox/settings/{id}/ticket-aging-colors', 'MailboxSettingsController@save')
        ->name('adamticketagingcolors.mailboxes.settings.save');
});

