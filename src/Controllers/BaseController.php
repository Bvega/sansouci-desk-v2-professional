<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Container;
use App\Core\Response;
use App\Security\SecurityManager;

abstract class BaseController
{
    protected Container $container;
    protected SecurityManager $security;

    public function __construct(Container $container)
    {
        $this->container = $container;
        $this->security = $container->get('security');
    }

    protected function redirect(string $path): Response
    {
        return Response::redirect($path);
    }
}