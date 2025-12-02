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

namespace MpSoft\MpLocalCarrier\Models;

use Db;
use DbQuery;
use ObjectModel;

class ModelCarrierCity extends ObjectModel
{
    public $id_carrier_brt_localita;
    public $id_carrier;
    public $id_country;
    public $country_iso_code;
    public $id_state;
    public $state_iso_code;
    public $city;
    public $postcode;
    public $active;
    public $date_add;
    public $date_upd;

    public static $definition = [
        'table' => 'carrier_brt_localita',
        'primary' => 'id_carrier_brt_localita',
        'fields' => [
            'id_carrier' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedId'],
            'id_country' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedId'],
            'country_iso_code' => ['type' => self::TYPE_STRING, 'validate' => 'isLanguageIsoCode', 'required' => true],
            'id_state' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedId'],
            'state_iso_code' => ['type' => self::TYPE_STRING, 'validate' => 'isLanguageIsoCode', 'required' => true],
            'city' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true],
            'postcode' => ['type' => self::TYPE_STRING, 'validate' => 'isPostCode', 'required' => true],
            'active' => ['type' => self::TYPE_INT, 'validate' => 'isBool'],
            'date_add' => ['type' => self::TYPE_DATE, 'validate' => 'isDate', 'required' => true],
            'date_upd' => ['type' => self::TYPE_DATE, 'validate' => 'isDate', 'required' => true],
        ],
    ];

    public function __construct($id = null, $id_lang = null)
    {
        parent::__construct($id, $id_lang);
    }

    public static function getCarrierCities($id_lang = 0)
    {
        $query = new DbQuery();
        $query
            ->select('*')
            ->from('carrier_brt_localita')
            ->orderBy('city ASC');

        if ($id_lang) {
            $query->where('id_lang = ' . (int) $id_lang);
        }

        try {
            $list = Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS($query);
        } catch (\Throwable $th) {
            return $th;
        }

        return $list;
    }

    public static function install()
    {
        $pfx = _DB_PREFIX_;

        $QUERY = "
            CREATE TABLE IF NOT EXISTS `{$pfx}carrier_brt_localita` (
                `id_carrier_brt_localita` int(11) NOT NULL AUTO_INCREMENT,
                `id_carrier` int(11) NOT NULL,
                `id_country` int(11) NOT NULL,
                `country_iso_code` char(2) NOT NULL,
                `id_state` int(11) NOT NULL,
                `state_iso_code` char(2) NOT NULL,
                `city` varchar(255) NOT NULL,
                `postcode` varchar(16) NOT NULL,
                `active` tinyint(1) NOT NULL,
                `date_add` datetime NOT NULL,
                `date_upd` datetime DEFAULT NULL,
                PRIMARY KEY (`id_carrier_brt_localita`),
                KEY `id_carrier` (`id_carrier`),
                KEY `id_country` (`id_country`),
                KEY `id_state` (`id_state`),
                KEY `country_iso_code` (`country_iso_code`),
                KEY `state_iso_code` (`state_iso_code`)
            ) ENGINE=InnoDB;
        ";

        try {
            $create = Db::getInstance()->execute($QUERY);
        } catch (\Exception $th) {
            return false;
        }

        return $create;
    }
}
