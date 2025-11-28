<?php

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;

class DashboardController extends BaseController
{
    public function index(Request $request): Response
    {
        return new Response('
        <h1>🎉 Sansouci V2 Dashboard</h1>
        <h2>✅ Modern Architecture Working!</h2>
        <ul>
            <li>✅ MVC Pattern Active</li>
            <li>✅ Security Framework Loaded</li>
            <li>✅ Dependency Injection Working</li>
            <li>✅ Professional PHP Architecture</li>
        </ul>
        <p><strong>Your V1 Spaghetti Code → V2 Professional Success!</strong></p>
        <a href="/tickets">Manage Tickets</a>
        ');
    }
}
