<?php

namespace App\Support;

use RuntimeException;

/** The card payment gateway could not be reached, refused the request or gave an unusable answer. */
class GatewayException extends RuntimeException {}
