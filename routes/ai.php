<?php

use App\Mcp\ExaminusServer;
use Laravel\Mcp\Facades\Mcp;

// Local door: a teacher's Claude Desktop or Claude Code starts this over stdio with their personal token.
Mcp::local('examinus', ExaminusServer::class);
