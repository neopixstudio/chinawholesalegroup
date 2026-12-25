<?php

namespace App\Mcp;

use RuntimeException;

/** A problem with what Claude asked for; its message is shown to Claude as the tool error. */
class McpException extends RuntimeException {}
