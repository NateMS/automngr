<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Event;
use Throwable;

/**
 * /up, the health check of the production image and of infra's deploy, as
 * Laravel's own health route, which this application's older bootstrap does
 * not register: 200, or 500 when a listener of DiagnosingHealth fails (the
 * database, AppServiceProvider). Outside the web middleware, so a check makes
 * no session.
 */
class HealthController
{
    public function __invoke(): Response
    {
        try {
            Event::dispatch(new DiagnosingHealth);
        } catch (Throwable $e) {
            report($e);

            return response('down', 500);
        }

        return response('up');
    }
}
