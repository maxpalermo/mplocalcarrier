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

use MpSoft\MpLocalCarrier\Helpers\GetTwigEnvironment;
use MpSoft\MpLocalCarrier\Models\ModelCarrierBrtLocalita;
use MpSoft\MpLocalCarrier\Models\ModelCarrierCity;
use PrestaShop\PrestaShop\Adapter\SymfonyContainer;

class AdminMpLocalCarrierController extends ModuleAdminController
{
    private $module_name;

    public function __construct()
    {
        $this->bootstrap = true;
        $this->context = Context::getContext();
        $this->module_name = 'mplocalcarrier';
        /** @var MpLocalCarrier $this->module */
        $this->module = Module::getInstanceByName($this->module_name);

        parent::__construct();

        if (Tools::isSubmit('ajax') && Tools::isSubmit('action')) {
            $action = 'ajaxProcess' . Tools::ucfirst(Tools::getValue('action'));
            if (!method_exists($this, $action)) {
                $this->response(['error' => 'Method not found'], 404);
                return;
            } else {
                $result = $this->$action();
                $this->response($result, 200);
                return;
            }
        }
    }

    public function ajaxProcessAddCarrier()
    {
        $idCarrierBrtLocalita = Tools::getValue('id_carrier_brt_localita');
        $carrierName = pSQL(Tools::getValue('carrier_name'));
        $updated = 0;

        $idCarrierBrtLocalita = explode(',', $idCarrierBrtLocalita);

        foreach ($idCarrierBrtLocalita as $id) {
            $model = new ModelCarrierBrtLocalita($id);
            if (\Validate::isLoadedObject($model)) {
                $res = $model->addCarrier($carrierName);
                $updated += $res ? 1 : 0;
            }
        }

        return [
            'success' => true,
            'updated' => $updated,
            'message' => 'Corrieri aggiunti con successo',
        ];
    }

    public function ajaxProcessRemoveCarrier()
    {
        $idCarrierBrtLocalita = Tools::getValue('id_carrier_brt_localita');
        $carrierName = pSQL(Tools::getValue('carrier_name'));
        $updated = 0;

        $idCarrierBrtLocalita = explode(',', $idCarrierBrtLocalita);

        foreach ($idCarrierBrtLocalita as $id) {
            $model = new ModelCarrierBrtLocalita($id);
            if (\Validate::isLoadedObject($model)) {
                $res = $model->removeCarrier($carrierName);
                $updated += $res ? 1 : 0;
            }
        }

        return [
            'success' => true,
            'updated' => $updated,
            'message' => 'Corrieri rimossi con successo',
        ];
    }

    public function ajaxProcessUploadFile()
    {
        $file = Tools::fileAttachment('fileUpload', false);
        if (!$file) {
            return ['error' => 'No file uploaded'];
        }

        // Usa il file ottenuto da Tools::fileAttachment
        $fileName = $file['name'];
        $fileTmpName = $file['tmp_name'];
        $fileSize = $file['size'];
        $fileError = $file['error'];
        $fileType = $file['mime'];

        // Validazioni base
        if ($fileError !== UPLOAD_ERR_OK) {
            return ['error' => 'Upload failed'];
        }

        if ($fileSize > 16 * 1024 * 1024) {  // 16MB
            return ['error' => 'File too large'];
        }

        $allowedTypes = ['application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
        if (!in_array($fileType, $allowedTypes)) {
            return ['error' => 'Invalid file type: ' . $fileType, 'allowed' => $allowedTypes];
        }

        $modulePath = _PS_MODULE_DIR_ . 'mplocalcarrier/';
        if (!file_exists($modulePath . 'vendor/autoload.php')) {
            return ['error' => 'Vendor autoload not found. Please run composer install in the module directory.'];
        }
        require_once $modulePath . 'vendor/autoload.php';

        try {
            /** @var \PhpOffice\PhpSpreadsheet\Spreadsheet $spreadsheet */
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($fileTmpName);
        } catch (\Exception $e) {
            return ['error' => 'Impossibile leggere il file XLSX: ' . $e->getMessage()];
        }

        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, true);

        if (empty($rows)) {
            return ['error' => 'Il file è vuoto'];
        }

        // Prima riga come intestazioni
        $headers = array_shift($rows);
        $headers = array_map('trim', $headers);

        $data = [];
        foreach ($rows as $row) {
            $assoc = [];
            foreach ($headers as $colKey => $header) {
                if ($header === '' || $header === null) {
                    continue;
                }
                $assoc[$header] = isset($row[$colKey]) ? $row[$colKey] : null;
            }
            if (!empty($assoc)) {
                $data[] = $assoc;
            }
        }

        $rows_affected = (int) $this->updateAliases($data);

        return [
            'success' => true,
            'rows_affected' => $rows_affected,
        ];
    }

    public function ajaxProcessEnableRecord()
    {
        return [
            'success' => $this->toggleRecord(Tools::getValue('id'), 1),
            'message' => 'Record abilitato con successo',
        ];
    }

    public function ajaxProcessDisableRecord()
    {
        return [
            'success' => $this->toggleRecord(Tools::getValue('id'), 0),
            'message' => 'Record disabilitato con successo',
        ];
    }

    public function ajaxProcessBatchToggleRows()
    {
        $ids = Tools::getValue('ids');
        $value = (int) Tools::getValue('value');

        if ($ids) {
            $db = Db::getInstance();
            $update = $db->update(
                ModelCarrierBrtLocalita::$definition['table'],
                [
                    'active' => $value,
                    'date_upd' => date('Y-m-d H:i:s')
                ],
                "`id_carrier_brt_localita` IN ({$ids})"
            );

            if (!$update) {
                $message = 'Impossibile abilitare/disabilitare i record: ' . $db->getMsgError();
            } else {
                $message = 'Record abilitati/disabilitati con successo';
            }

            return [
                'success' => $update,
                'message' => $message,
            ];
        }

        return [
            'success' => false,
            'message' => 'Selezionare almeno una riga',
        ];
    }

    public function toggleRecord($id, $value = null)
    {
        $model = new ModelCarrierBrtLocalita($id);

        if ($value === null) {
            $value = $model->active ? 0 : 1;
        }

        if (\Validate::isLoadedObject($model)) {
            $model->active = $value;
            return $model->update();
        }

        return false;
    }

    protected function updateAliases($data)
    {
        $rows_affected = 0;
        $db = Db::getInstance();
        foreach ($data as $row) {
            $alias = $row['ALIAS'] ?? null;
            if ($alias) {
                $aliases = explode(',', $alias);
                $aliases = array_map(function ($aliasItem) {
                    $aliasItem = trim(Tools::strtolower($aliasItem));
                    $aliasItem = str_replace(["'", '.', '-', '(', ')'], '', $aliasItem);

                    // Remove any remaining special characters
                    $aliasItem = preg_replace('/[^a-zA-Z0-9]/', '', $aliasItem);

                    return $aliasItem;
                }, $aliases);
                $aliases = array_unique((array_filter($aliases)));
                $aliasJson = empty($aliases) ? null : json_encode($aliases);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    PrestaShopLogger::addLog('JSON encode error: ' . json_last_error_msg(), 3);
                    continue;
                }

                $res = $db->update(
                    ModelCarrierBrtLocalita::$definition['table'],
                    [
                        'alias' => $aliasJson,
                        'date_upd' => date('Y-m-d H:i:s')
                    ],
                    "`cap` = '" . pSQL($row['CAP'])
                        . "' AND `localita` = '" . pSQL($row['LOCALITA'])
                        . "' AND `prov` = '" . pSQL($row['PROV']) . "'"
                );

                $rows_affected += $db->Affected_Rows();
            }
        }

        return $rows_affected;
    }

    public function response($data, $code = 200)
    {
        header('Content-Type: application/json');
        http_response_code($code);
        exit(json_encode($data));
    }

    public function initContent()
    {
        $id_lang = (int) Context::getContext()->language->id;
        $twig = (new GetTwigEnvironment($this->module_name))->load('@ModuleTwig/Template/Controllers/Admin/AdmiMpLocalcarrier.html.twig');
        $this->content = $twig->render([
            'title' => 'hello',
            'adminControllerUrl' => $this->context->link->getAdminLink($this->controller_name),
            'carriers' => Carrier::getCarriers($id_lang),
            'localita' => ModelCarrierBrtLocalita::getLocalita(),
        ]);

        parent::initContent();
    }

    public function ajaxProcessGetLocalita()
    {
        $this->response([
            'localita' => ModelCarrierBrtLocalita::getLocalita(),
        ]);
    }

    public function ajaxProcessGetBrtCitiesList()
    {
        $offset = Tools::getValue('offset', 0);
        $limit = Tools::getValue('limit', 20);
        // $search = Tools::getValue('search', '');
        $sort = Tools::getValue('sort', 'a.prov, a.localita');
        $order = Tools::getValue('order', 'ASC');
        $filter = Tools::getValue('filter', '');
        if ($filter) {
            $filter = json_decode($filter, true);
        }

        $db = Db::getInstance();
        $query = new DbQuery();

        $query
            ->select('a.id_carrier_brt_localita')
            ->select('a.cap')
            ->select('a.localita')
            ->select('a.prov')
            ->select('a.zone')
            ->select('a.tempi')
            ->select('a.alias')
            ->select('a.active')
            ->select('a.carrier')
            ->select('a.date_add')
            ->select('a.date_upd')
            ->from('carrier_brt_localita', 'a')
            ->orderBy("{$sort} {$order}")
            ->limit($limit, $offset);

        $queryCount = new DbQuery();
        $queryCount
            ->select('count(a.id_carrier_brt_localita) as total')
            ->from('carrier_brt_localita', 'a');

        if ($filter && is_array($filter)) {
            $localita = pSQL($filter['localita'] ?? '');
            $prov = pSQL($filter['prov'] ?? '');
            $cap = pSQL($filter['cap'] ?? '');
            $id = (int) ($filter['id_carrier_brt_localita'] ?? 0);
            $zone = pSQL($filter['zone'] ?? '');
            $tempi = pSQL($filter['tempi'] ?? '');
            $carrier = pSQL($filter['carrier'] ?? '');
            $active = (int) ($filter['active'] ?? 0);
            $alias = pSQL($filter['alias'] ?? '');

            if ($localita) {
                $query->where("a.localita LIKE '%{$localita}%'");
                $queryCount->where("a.localita LIKE '%{$localita}%'");
            }
            if ($prov) {
                $query->where("a.prov LIKE '%{$prov}%'");
                $queryCount->where("a.prov LIKE '%{$prov}%'");
            }
            if ($cap) {
                $query->where("a.cap LIKE '%{$cap}%'");
                $queryCount->where("a.cap LIKE '%{$cap}%'");
            }
            if ($id) {
                $query->where("a.id_carrier_brt_localita = {$id}");
                $queryCount->where("a.id_carrier_brt_localita = {$id}");
            }
            if ($zone) {
                $query->where("a.zone LIKE '%{$zone}%'");
                $queryCount->where("a.zone LIKE '%{$zone}%'");
            }
            if ($tempi) {
                $query->where("a.tempi LIKE '%{$tempi}%'");
                $queryCount->where("a.tempi LIKE '%{$tempi}%'");
            }
            if ($carrier) {
                // Cerca nel json
                $query->where("JSON_CONTAINS(a.carrier, '" . pSQL($carrier) . "')");
                $queryCount->where("JSON_CONTAINS(a.carrier, '" . pSQL($carrier) . "')");
            }
            if ($active) {
                $query->where("a.active = {$active}");
                $queryCount->where("a.active = {$active}");
            }
            if ($alias) {
                // Cerca nel json
                $query->where("JSON_CONTAINS(a.alias, '" . pSQL($alias) . "')");
                $queryCount->where("JSON_CONTAINS(a.alias, '" . pSQL($alias) . "')");
            }
        }

        $total = $db->getValue($queryCount);

        $result = $db->executeS($query);
        if (!$result) {
            $result = [];
        }

        return [
            'rows' => $result,
            'total' => (int) $total,
            'totalNotFiltered' => (int) $total,
            'offset' => (int) $offset,
            'limit' => (int) $limit,
        ];
    }

    public function ajaxProcessAddAlias()
    {
        $id = (int) Tools::getValue('id_carrier_brt_localita');
        $alias = trim(Tools::getValue('alias'));

        $record = new ModelCarrierBrtLocalita($id);
        if (!Validate::isLoadedObject($record)) {
            $this->response([
                'error' => 'Record not found',
            ], 400);
        }

        $fixAlias = str_replace([' ', '-', "'", '.', '(', ')', '&', '#'], '', $alias);

        $aliases = array_values($record->alias);

        $aliases[] = $fixAlias;
        $aliases = array_unique($aliases);
        asort($aliases);
        $record->alias = $aliases;

        $result = $record->update();

        if (!$result) {
            $this->response([
                'error' => 'Update failed',
            ], 400);
        }

        $this->response([
            'id' => $id,
            'alias' => $alias,
            'success' => (int) $result,
        ]);
    }

    public function ajaxProcessDeleteAlias()
    {
        $id = (int) Tools::getValue('id');
        $aliasToDelete = pSQL(Tools::getValue('alias'));

        $record = new ModelCarrierBrtLocalita($id);
        if (!Validate::isLoadedObject($record)) {
            $this->response([
                'error' => 'Record not found',
            ], 400);
        }

        $aliases = array_values($record->alias);
        $aliases = array_filter($aliases, fn($item) => $item !== $aliasToDelete);
        $record->alias = $aliases;
        $result = $record->update();

        if (!$result) {
            $this->response([
                'error' => 'Update failed',
            ], 400);
        }

        $this->response([
            'id' => $id,
            'success' => (int) $result,
        ]);
    }
}
