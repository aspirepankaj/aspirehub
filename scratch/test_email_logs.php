<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$admin = App\Models\User::whereHas('admin')->first();
auth()->login($admin);
$html = app(Illuminate\Contracts\Http\Kernel::class)->handle(Illuminate\Http\Request::create('/adminadspnl/email-logs', 'GET'))->getContent();
echo 'Rendered rows: ' . substr_count($html, 'Reset Password Notification') . PHP_EOL;
