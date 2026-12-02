<?php

namespace Config;

use CodeIgniter\Config\BaseService;

/**
 * Services Configuration file.
 *
 * Services are simply other classes/libraries that the system uses
 * to do its job. This is used by CodeIgniter to allow the core of the
 * framework to be swapped out easily without affecting the usage within
 * the rest of your application.
 *
 * This file holds any application-specific services, or service overrides
 * that you might need. An example has been included with the general
 * method format you should use for your service methods. For more examples,
 * see the core Services file at system/Config/Services.php.
 */
class Services extends BaseService
{
    public static function workingDayCalculator(bool $getShared = true): \App\Libraries\Remunerasi\WorkingDayCalculator
    {
        if ($getShared) {
            return static::getSharedInstance('workingDayCalculator');
        }

        return new \App\Libraries\Remunerasi\WorkingDayCalculator();
    }

    public static function tugasTambahanRemunerasi(bool $getShared = true): \App\Libraries\Remunerasi\TugasTambahanRemunerasiService
    {
        if ($getShared) {
            return static::getSharedInstance('tugasTambahanRemunerasi');
        }

        return new \App\Libraries\Remunerasi\TugasTambahanRemunerasiService(
            workingDayCalculator: static::workingDayCalculator($getShared)
        );
    }
}
