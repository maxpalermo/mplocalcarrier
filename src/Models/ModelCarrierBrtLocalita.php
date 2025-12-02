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

use \Db;
use \DbQuery;

class ModelCarrierBrtLocalita extends \ObjectModel
{
    public $id_carrier_brt_localita;
    public $cap;
    public $localita;
    public $prov;
    public $zone;
    public $tempi;
    public $alias;
    public $active;
    public $carrier;
    public $date_add;
    public $date_upd;

    public static $definition = [
        'table' => 'carrier_brt_localita',
        'primary' => 'id_carrier_brt_localita',
        'fields' => [
            'cap' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true],
            'localita' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true],
            'prov' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true],
            'zone' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true],
            'tempi' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true],
            'alias' => ['type' => self::TYPE_STRING, 'validate' => 'isAnything', 'required' => true, 'size' => 3999999],
            'active' => ['type' => self::TYPE_INT, 'validate' => 'isBool'],
            'carrier' => ['type' => self::TYPE_STRING, 'validate' => 'isAnything', 'required' => true, 'size' => 3999999],
            'date_add' => ['type' => self::TYPE_DATE, 'validate' => 'isDate', 'required' => true],
            'date_upd' => ['type' => self::TYPE_DATE, 'validate' => 'isDate', 'required' => true],
        ],
    ];

    public function __construct($id = null, $id_lang = null)
    {
        parent::__construct($id, $id_lang);
        if ($this->alias) {
            $this->alias = json_decode($this->alias, true);
        } else {
            $this->alias = [];
        }

        if ($this->carrier) {
            $this->carrier = json_decode($this->carrier, true);
        } else {
            $this->carrier = [];
        }
    }

    public static function install()
    {
        $pfx = _DB_PREFIX_;
        $engine = _MYSQL_ENGINE_;

        $QUERYDEL = "DROP TABLE IF EXISTS `{$pfx}carrier_brt_localita`";

        $QUERY = "
            CREATE TABLE IF NOT EXISTS `{$pfx}carrier_brt_localita` (
                `id_carrier_brt_localita` int(11) NOT NULL AUTO_INCREMENT,
                `cap` char(5) NOT NULL,
                `localita` varchar(64) NOT NULL,
                `prov` char(2) NOT NULL,
                `zone` char(1) NOT NULL,
                `tempi` varchar(10) NOT NULL,
                `alias` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`alias`)),
                `active` tinyint(1) NOT NULL DEFAULT 0,
                `carrier` longtext NULL CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`carrier`)),
                `date_add` datetime NOT NULL,
                `date_upd` datetime NOT NULL DEFAULT current_timestamp(),
                PRIMARY KEY (`id_carrier_brt_localita`),
                UNIQUE KEY `cap_2` (`cap`,`localita`,`prov`,`zone`,`tempi`),
                KEY `cap` (`cap`),
                KEY `localita` (`localita`),
                KEY `prov` (`prov`)
            ) ENGINE={$engine}
        ";

        try {
            $delete = Db::getInstance(_PS_USE_SQL_SLAVE_)->execute($QUERYDEL);
            $create = Db::getInstance(_PS_USE_SQL_SLAVE_)->execute($QUERY);
        } catch (\Exception $th) {
            \PrestaShopLogger::addLog('MpLocalCarrier::install: ' . $th->getMessage());
            return false;
        }

        return $delete && $create;
    }

    private function decode()
    {
        try {
            if (!is_array($this->alias)) {
                $this->alias = json_decode($this->alias, true, 512, JSON_THROW_ON_ERROR);
            }
            $this->alias = array_values($this->alias);
        } catch (\Throwable $th) {
            $this->alias = [];
        }

        try {
            if (!is_array($this->carrier)) {
                $this->carrier = json_decode($this->carrier, true, 512, JSON_THROW_ON_ERROR);
            }
            $this->carrier = array_values($this->carrier);
        } catch (\Throwable $th) {
            $this->carrier = [];
        }
    }

    private function encode()
    {
        if (is_array($this->alias)) {
            $this->alias = array_values($this->alias);
            $this->alias = json_encode($this->alias);
        } else {
            $this->alias = json_encode([]);
        }

        if (is_array($this->carrier)) {
            $this->carrier = array_values($this->carrier);
            $this->carrier = json_encode($this->carrier);
        } else {
            $this->carrier = json_encode([]);
        }
    }

    public function add($auto_date = true, $null_values = false)
    {
        $this->encode();

        return parent::add($auto_date, $null_values);
    }

    public function update($null_values = false)
    {
        $this->encode();

        return parent::update($null_values);
    }

    public function addCarrier($carrier)
    {
        $this->decode();

        $this->carrier[] = $carrier;
        $this->carrier = array_unique($this->carrier);

        return $this->update();
    }

    public function removeCarrier($carrier)
    {
        $this->decode();

        $this->carrier = array_filter($this->carrier, fn($item) => $item !== $carrier);

        $this->carrier = array_unique($this->carrier);

        return $this->update();
    }

    public static function importJson(&$errors = [])
    {
        $errors = [];
        $json = file_get_contents(_PS_MODULE_DIR_ . 'mplocalcarrier/data/brt_localita.json');
        $data = json_decode($json, true);

        \PrestaShopLogger::addLog('MpLocalCarrier importJson: total rows ' . count($data));

        Db::getInstance(_PS_USE_SQL_SLAVE_)->execute('TRUNCATE TABLE ' . _DB_PREFIX_ . 'carrier_brt_localita');

        foreach ($data as $item) {
            $model = new self();
            $model->cap = $item['CAP'];
            $model->localita = $item['LOCALITA'];
            $model->prov = $item['PROV'];
            $model->zone = $item['ZONE'];
            $model->tempi = $item['TEMPI'];
            $model->alias = [];
            $model->active = 1;
            $model->date_add = date('Y-m-d H:i:s');
            $model->date_upd = date('Y-m-d H:i:s');
            try {
                $model->add();
            } catch (\Throwable $th) {
                $errors[] = "{RIGA: {$item['CAP']}} {$item['LOCALITA']} {$item['PROV']} {$item['ZONE']} {$item['TEMPI']}: {$th->getMessage()}";
                continue;
            }
        }

        $db = Db::getInstance(_PS_USE_SQL_SLAVE_);
        $result = (int) $db->getValue('SELECT count(*) FROM ' . _DB_PREFIX_ . 'carrier_brt_localita');

        \PrestaShopLogger::addLog("MpLocalCarrier importJson: inserted rows: {$result}");

        return (bool) $result;
    }

    public static function getLocalita()
    {
        $query = new DbQuery();
        $query
            ->select('*')
            ->from('carrier_brt_localita')
            ->orderBy('localita ASC');

        try {
            $list = Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS($query);
        } catch (\Throwable $th) {
            return $th;
        }

        return $list;
    }

    public static function getPostcodes()
    {
        $db = Db::getInstance(_PS_USE_SQL_SLAVE_);
        $result = $db->executeS('SELECT DISTINCT cap FROM ' . _DB_PREFIX_ . 'carrier_brt_localita ORDER BY cap ASC');

        $postcodes = array_column($result, 'cap');

        return $postcodes;
    }

    public static function getStates()
    {
        $db = Db::getInstance(_PS_USE_SQL_SLAVE_);
        $result = $db->executeS('SELECT DISTINCT prov FROM ' . _DB_PREFIX_ . 'carrier_brt_localita ORDER BY prov ASC');

        $states = array_column($result, 'prov');

        return $states;
    }

    public static function getCitiesFromPostcode($postcode)
    {
        $db = Db::getInstance(_PS_USE_SQL_SLAVE_);
        $table = _DB_PREFIX_ . 'carrier_brt_localita';
        $postcode = pSQL($postcode);

        $result = $db->executeS(
            "SELECT
                id_carrier_brt_localita as id,
                localita
            FROM
                {$table}
            WHERE
                cap = {$postcode}
            ORDER BY
                localita ASC"
        );

        return $result;
    }

    public static function getCarriersByAddress(\Address $address)
    {
        $db = Db::getInstance(_PS_USE_SQL_SLAVE_);
        $table = _DB_PREFIX_ . 'carrier_brt_localita';

        if (!\Validate::isLoadedObject($address)) {
            return [];
        }

        $postcode = pSQL($address->postcode);
        $city = pSQL($address->city);
        $city = str_replace(["'", '"', ',', ';', ' ', '.', '(', ')'], '', $city);
        $city = strtolower($city);

        $carriers = $db->getValue("
            SELECT carrier
            FROM {$table}
            WHERE
                cap LIKE '{$postcode}'
                OR LOWER(
                    REPLACE(
                        REPLACE(
                            REPLACE(
                                REPLACE(
                                    REPLACE(
                                        REPLACE(
                                            REPLACE(
                                                REPLACE(localita,
                                                    '''', ''
                                                ),
                                                '\"', ''
                                            ),
                                            ',', ''
                                        ),
                                        ';', ''
                                    ),
                                    ' ', ''
                                ),
                                '.', ''
                            ),
                            '(', ''
                        ),
                        ')', ''
                    )
                ) = '{$city}'
                OR JSON_SEARCH(alias, 'one', '{$city}') IS NOT NULL
            ORDER BY localita ASC
        ");

        if ($carriers) {
            return json_decode($carriers, true);
        }

        return [];
    }
}
