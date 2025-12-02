<?php

/**
 * Copyright since 2007 PrestaShop SA and Contributors
 * PrestaShop is an International Registered Trademark & Property of PrestaShop SA
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License version 3.0
 * that is bundled with this package in the file LICENSE.md.
 * It is also available through the world-wide-web at this URL:
 * https://opensource.org/licenses/AFL-3.0
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to license@prestashop.com so we can send you a copy immediately.
 *
 * @author    Massimiliano Palermo <maxx.palermo@gmail.com>
 * @copyright Since 2016 Massimiliano Palermo
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */

namespace MpSoft\MpLocalCarrier\Helpers;

use MpSoft\MpLocalCarrier\Helpers\DependencyHelper;

class CarrierCityHelper extends DependencyHelper
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getRows()
    {
        $connection = $this->connection;
        $table = _DB_PREFIX_ . 'carrier_brt_localita';
        $query = "SELECT * FROM {$table} order by country_iso_code, state_iso_code, city, postcode";
        $stmt = $connection->prepare($query);
        $result = $stmt->executeQuery();
        $rows = $result->fetchAllAssociative();

        return $rows;
    }
}
