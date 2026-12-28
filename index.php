<?php

require __DIR__ . '/app/bootstrap.php';

dispatchRequest(require APP_ROOT . '/app/config/routes.php');
