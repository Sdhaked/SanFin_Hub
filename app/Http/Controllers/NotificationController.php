<?php

namespace App\Http\Controllers;

use App\Services\AlertService;

class NotificationController extends Controller
{
    public function __invoke(AlertService $alertService)
    {
        return view('notifications.index', ['alerts' => $alertService->all($this->assignedEntityIds())]);
    }
}
