<?php

namespace App\Contracts;

use App\Enums\OtpChannel;
use App\Otp\OtpMessage;
use App\Otp\OtpSendResult;

interface OtpProvider
{
    public function channel(): OtpChannel;

    public function send(OtpMessage $message): OtpSendResult;
}
