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

use PhpOffice\PhpSpreadsheet\IOFactory;

class importXlsx extends DependencyHelper
{
    public function __construct()
    {
        parent::__construct();
    }

    public function run($rows)
    {

    }

    public function createAssociativeArray($rows)
    {
        //Elimino la prima riga d'intestazione
        array_shift($rows);

        //Recupero l'header
        $header = array_map(function ($item) {
            return strtolower(trim($item));
        }, array_shift($rows));


        //Creo l'array associativo
        $assoc = array_map(function ($riga) use ($header) {
            return array_combine($header, $riga);
        }, $rows);

        //Filtro il risultato eliminando le colonne non necessarie
        $allowColumns = ['dlycap', 'dlyloc', 'dlyprv', 'dlyiso'];
        $filtered = $this->filterColumns($assoc, $allowColumns);

        return $filtered;
    }

    public function getSpreadSheet($filePath)
    {
        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($filePath);
        $sheet = $spreadsheet->getActiveSheet();

        $data = [];
        foreach ($sheet->getRowIterator() as $row) {
            $rowData = [];
            $isEmpty = true;

            foreach ($row->getCellIterator() as $cell) {
                $value = $cell->getValue();
                if ($value !== null && $value !== '') {
                    $isEmpty = false;
                }
                $rowData[] = trim($value);
            }

            if (!$isEmpty) {
                $data[] = $rowData;
            }
        }

        return $data;
    }

    public function filterColumns($array, $allowColumns)
    {
        return array_map(function ($item) use ($allowColumns) {
            return array_intersect_key($item, array_flip($allowColumns));
        }, $array);
    }
}