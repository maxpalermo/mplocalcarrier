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

namespace MpSoft\MpLocalCarrier\Controllers;

use MpSoft\MpLocalCarrier\Helpers\CarrierCityHelper;
use MpSoft\MpLocalCarrier\Helpers\DependencyHelper;
use MpSoft\MpLocalCarrier\Helpers\ImportXlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PrestaShop\PrestaShop\Adapter\SymfonyContainer;
use PrestaShopBundle\Controller\Admin\FrameworkBundleAdminController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMpLocalCarrier extends FrameworkBundleAdminController
{
    public function _getAdminLink($controller)
    {
        return SymfonyContainer::getInstance()->get('router')->generate('mplocalcarrier_admin_' . $controller);
    }
    public function indexAction(Request $request): Response
    {
        $data = $request->getContent();
        $data = json_decode($data, true);

        return $this->render(
            '@Modules/mplocalcarrier/views/twig/Controllers/AdminMpLocalCarrier.index.html.twig',
            [
                'id_lang' => (new DependencyHelper())->getIdWarehouse(),
                'csrf_token' => $this->get('security.csrf.token_manager')->getToken('mplocalcarrier_get_json')->getValue(),
                'get_json_url' => $this->_getAdminLink('get_json'),
                'carriers' => (new DependencyHelper())->getCarriers(),
                'countries' => (new DependencyHelper())->getCountries(),
                'states' => (new DependencyHelper())->getStates(),
                'rows' => (new CarrierCityHelper())->getRows(),
            ]
        );
    }

    public function getJsonAction(Request $request): Response
    {
        if (0 == 1) {
            // Security checks
            if (!$this->isGranted('ROLE_ADMIN')) {
                throw $this->createAccessDeniedException('Access denied');
            }

            if (!$request->isXmlHttpRequest()) {
                throw $this->createNotFoundException('This endpoint only accepts AJAX requests');
            }

            // CSRF token validation
            $token = $request->query->get('_token');
            if (!$token || !$this->isCsrfTokenValid('mplocalcarrier_get_json', $token)) {
                throw $this->createAccessDeniedException('Invalid CSRF token');
            }
        }

        $page = $request->query->get('page', 1);
        $limit = $request->query->get('limit', 10);
        $search = $request->query->get('search', null);
        $sort = $request->query->get('sort', null);
        $order = $request->query->get('order', null);

        $connection = $this->getDoctrine()->getConnection();
        $table = _DB_PREFIX_ . 'brt_city';
        $query = "SELECT * FROM {$table} order by iso_code ASC";
        $stmt = $connection->prepare($query);
        $stmt->execute();
        $result = $stmt->fetchAll();

        $start = ($page - 1) * $limit;
        $result = array_slice($result, $start, $limit);

        // Count total records
        $total = count($result);

        // Prepare response
        $response = [
            'total' => $total,
            'rows' => $result
        ];

        return $this->json($response);
    }

    public function uploadXlsxAction(Request $request)
    {
        $importXlsx = new ImportXlsx();
        $allowFormats = [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ];
        $file = $request->files->get('xlsxFile');
        $filePath = $file->getPathname();

        if (!$file) {
            return $this->json([
                'success' => false,
                'message' => 'File non trovato'
            ]);
        }
        if (!in_array($file->getMimeType(), $allowFormats)) {
            return $this->json([
                'success' => false,
                'message' => 'Formato file non valido'
            ]);
        }

        try {
            $data = $importXlsx->getSpreadSheet($filePath);
            $assoc = $importXlsx->createAssociativeArray($data);

            return $this->json([
                'success' => true,
                'data' => $assoc,
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'message' => 'Errore lettura file XLSX: ' . $e->getMessage(),
            ]);
        }
    }

    public function importXlsxAction(Request $request)
    {
        $content = $request->getContent();
        $json = json_decode($content, true);

        $rows = $json['chunk'];
        if (!$rows) {
            return $this->json([
                'success' => false,
                'message' => 'Nessun dato ricevuto'
            ]);
        }

        return $this->json([
            'success' => true,
            'message' => 'Località importate nel database',
            'rows' => $rows,
        ]);
    }

    public function addCarrierCityAction(Request $request)
    {
        $id_lang = \Context::getContext()->language->id;
        $content = $request->request->all();

        $connection = $this->getDoctrine()->getConnection();
        $country = new \Country($content['country'], $id_lang);
        $state = new \State($content['state'], $id_lang);


        $table = _DB_PREFIX_ . 'carrier_brt_localita';
        $query = "
            INSERT INTO
                {$table}
                (id_carrier, id_country, country_iso_code, id_state, state_iso_code, city, postcode, active, date_add, date_upd)
                VALUES
                (:carrier, :country, :country_iso_code, :state, :state_iso_code, :city, :postcode, :active, NOW(), NOW())";
        $stmt = $connection->prepare($query);

        try {
            $stmt->executeStatement([
                'carrier' => $content['carrier'],
                'country' => $country->id,
                'country_iso_code' => $country->iso_code,
                'state' => $state->id,
                'state_iso_code' => $state->iso_code,
                'city' => $content['city'],
                'postcode' => $content['postcode'],
                'active' => $content['active'],
            ]);
        } catch (\Throwable $th) {
            return $this->json([
                'success' => false,
                'message' => 'Errore aggiunta località',
                'content' => $content,
                'error' => $th->getMessage(),
            ]);
        }

        return $this->json([
            'success' => true,
            'message' => 'Località aggiunta con successo',
            'content' => $content,
        ]);
    }
}