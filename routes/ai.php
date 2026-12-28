<?php

use App\Mcp\Servers\TrainerServer;
use Laravel\Mcp\Facades\Mcp;

// Локальный сервер: Claude на этом же компьютере запускает его командой «php artisan mcp:start trainer».
Mcp::local('trainer', TrainerServer::class);
