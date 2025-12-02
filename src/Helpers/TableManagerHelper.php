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


class TableManagerHelper
{
    public static function executeQueryFromFile($filename)
    {
        if (!file_exists($filename)) {
            \PrestaShopLogger::addLog('File ' . $filename . ' not found', 1, 0, 'Connection');
            return true;
        }

        $content = file_get_contents($filename);
        $statements = explode(";", $content);
        $connection = \Db::getInstance();

        foreach ($statements as $statement) {
            $query = trim($statement);
            $query = str_replace("{pfx}", _DB_PREFIX_, $query);
            if ($query) {
                try {
                    $connection->execute($query);
                } catch (\Throwable $th) {
                    \PrestaShopLogger::addLog($th->getMessage(), 1, $th->getCode(), 'Connection');
                    return false;
                }
            }
        }

        return true;
    }
}