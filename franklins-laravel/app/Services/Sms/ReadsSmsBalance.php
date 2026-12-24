<?php

namespace App\Services\Sms;

/** A provider that can tell what is left on the account. The Admin Panel then shows it. */
interface ReadsSmsBalance
{
    /**
     * Asked from the provider each time, with the saved details.
     *
     * @throws SmsException when it can't be read. The text is shown to the admin.
     */
    public function balance(): SmsBalance;
}
