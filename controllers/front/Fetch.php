<?php

use MpSoft\MpLocalCarrier\Models\ModelCarrierBrtLocalita;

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
class MpLocalCarrierFetchModuleFrontController extends ModuleFrontController
{
    public function __construct()
    {
        parent::__construct();
        $this->module = Module::getInstanceByName('mplocalcarrier');
        $this->context = Context::getContext();
        if (Tools::isSubmit('ajax') && Tools::isSubmit('action')) {
            $this->ajax = true;
            $action = Tools::getValue('action');
            if (!preg_match('/Action$/', $action)) {
                $action = "{$action}Action";
            }
            if (method_exists($this, $action)) {
                $data = json_decode(Tools::getValue('data', []), true);
                $this->response($this->$action($data));
            }
        }
    }

    private function response($data, $status = 200)
    {
        header('Content-Type: application/json');
        http_response_code($status);
        echo json_encode($data);
        exit;
    }

    public function getCitiesFromPostcodeAction($data)
    {
        $postcode = $data['postcode'] ?? null;
        if (empty($postcode)) {
            return $this->response(['success' => false, 'error' => 'Postcode is required']);
        }

        $cities = ModelCarrierBrtLocalita::getCitiesFromPostcode($postcode);
        if (empty($cities)) {
            return $this->response(['success' => false, 'error' => 'Cities not found']);
        }

        return $this->response(['success' => true, 'cities' => $cities]);
    }

    public function getBartoliniCityRowAction($data)
    {
        $idRow = $data['city'] ?? null;
        if (empty($idRow)) {
            return $this->response(['success' => false, 'error' => 'City is required']);
        }

        $row = new ModelCarrierBrtLocalita($idRow);
        if (!\Validate::isLoadedObject($row)) {
            return $this->response([
                'success' => false,
                'error' => 'City not found',
            ]);
        }

        $postcodes = ModelCarrierBrtLocalita::getPostcodes();
        $states = ModelCarrierBrtLocalita::getStates();

        return $this->response([
            'success' => true,
            'row' => $row,
            'postcodes' => $postcodes,
            'states' => $states
        ]);
    }
}
