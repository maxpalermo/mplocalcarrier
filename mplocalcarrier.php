<?php

/**
 * Copyright since 2007 PrestaShop SA and Contributors
 * PrestaShop is an International Registered Trademark & Property of PrestaShop SA.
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
if (!defined('_PS_VERSION_')) {
    exit;
}

use MpSoft\MpLocalCarrier\Helpers\GetTwigEnvironment;
use MpSoft\MpLocalCarrier\Models\ModelCarrierBrtLocalita;
use PrestaShop\PrestaShop\Adapter\SymfonyContainer;
use PrestaShop\PrestaShop\Core\Grid\Column\Type\Common\HtmlColumn;
use PrestaShop\PrestaShop\Core\Grid\Filter\Filter;
use PrestaShop\PrestaShop\Core\Module\WidgetInterface;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

class MpLocalCarrier extends Module implements WidgetInterface
{
    private $hookWidgetList = [];
    private $hookActionList = [];

    public function __construct()
    {
        $this->name = 'mplocalcarrier';
        $this->tab = 'administration';
        $this->version = '0.9.95';
        $this->author = 'Massimiliano Palermo';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => _PS_VERSION_];
        $this->bootstrap = true;
        parent::__construct();
        $this->displayName = $this->l('MP Corriere Locale');
        $this->description = $this->l('Scelta del corriere in base alla località.');
        $this->hookActionList = [
            'actionAdminControllerSetMedia',
            'actionFrontControllerSetMedia',
            'actionOrderGridDefinitionModifier',
            'actionOrderGridQueryBuilderModifier',
            'actionOrderGridDataModifier',
            'actionCarrierProcess',
            'actionFilterDeliveryOptionList',
            'displayAdminOrder',
            'displayAdminOrderCreateExtraButtons',
            'displayAdminOrderMain',
            'displayAdminOrderMainBottom',
            'displayAdminOrderSide',
            'displayAdminOrderSideBottom',
            'displayAdminOrderTabContent',
            'displayAdminOrderTabLink',
            'displayAdminOrderTop',
            'displayAdminOrderCreate',
            'displayAdminOrderCreateCarrierOptions',
            'displayAddressSelectorBottom',
            'displayCarrierList',
            'displayCarrierExtraContent',
            'displayAfterCarrier',
            'displayBeforeCarrier',
        ];
        $this->hookWidgetList = [];
    }

    public function renderWidget($hookName, array $configuration)
    {
        switch ($hookName) {
            case 'displayAdminOrderTop':
                $template = "@ModuleTwig/Widget/{$hookName}.html.twig";
                $twig = (new GetTwigEnvironment($this->name))->load($template);

                $widgetVars = $this->getWidgetVariables($hookName, $configuration);
                return $twig->render($widgetVars);
            case 'displayBeforeCarrier':
                // nothing
            case 'displayAfterCarrier':
                // nothing
            case 'displayAdditionalCustomerAddressFields':
                // nothing
            case 'displayAddressSelectorBottom':
                // return $this->renderDeliveryAddress();
            default:
                return '';
        }
    }

    public function getWidgetVariables($hookName, array $configuration)
    {
        $hooks = $this->hookWidgetList;
        if (in_array($hookName, $hooks)) {
            $method = str_replace('display', 'widget', $hookName);
            if (method_exists($this, $method)) {
                return $this->$method($configuration);
            }
        }

        return [];
    }

    public function widgetAdminOrderTop($params)
    {
        $id_order = (int) $params['id_order'];
        $order = new Order($id_order);
        if (!Validate::isLoadedObject($order)) {
            return false;
        }
        $hasDelivery = $order->delivery_number ?: false;
        $hasInvoice = $order->invoice_number ?: false;

        return [
            'id_order' => $id_order,
            'has_delivery' => $hasDelivery,
            'has_invoice' => $hasInvoice,
        ];
    }

    protected function renderDeliveryAddress()
    {
        $template = '@ModuleTwig/Front/DeliveryAddress.html.twig';
        $postcodes = ModelCarrierBrtLocalita::getPostcodes();
        $states = ModelCarrierBrtLocalita::getStates();
        $select2Path = $this->getPathUri() . '/views/assets/components/select-2/';

        $twig = (new GetTwigEnvironment($this->name))->load($template);
        return $twig->render([
            'ajaxUrl' => $this->context->link->getModuleLink($this->name, 'Fetch'),
            'postcodes' => $postcodes,
            'states' => $states,
            'select2Path' => $select2Path,
        ]);
    }

    public function install()
    {
        if (!parent::install()) {
            return false;
        }

        // Crea la voce di menu AdminStockAdv sotto AdminStock
        $tabRepository = SymfonyContainer::getInstance()->get('prestashop.core.admin.tab.repository');
        $parentTabId = $tabRepository->findOneIdByClassName('AdminParentShipping');

        $tab = new Tab();
        $tab->active = 1;
        $tab->class_name = 'AdminMpLocalCarrier';
        $tab->module = $this->name;
        $tab->id_parent = $parentTabId;

        foreach (Language::getLanguages(true) as $lang) {
            $tab->name[$lang['id_lang']] = 'MP Corriere Locale';
        }

        if (!$tab->add()) {
            return false;
        }

        $hooks = array_merge($this->hookActionList, $this->hookWidgetList);
        error_clear_last();
        $resultHooks = (int) $this->registerHook($hooks);
        if (!$resultHooks) {
            PrestaShopLogger::addLog('MpLocalCarrier install Hooks error' . json_encode(error_get_last()));
            return false;
        }

        error_clear_last();
        $resultInstallTable = ModelCarrierBrtLocalita::install();
        if (!$resultInstallTable) {
            PrestaShopLogger::addLog('MpLocalCarrier install Table error: ' . json_encode(error_get_last()));
            return false;
        }

        error_clear_last();
        $resultImportJson = ModelCarrierBrtLocalita::importJson();
        if (!$resultImportJson) {
            PrestaShopLogger::addLog('MpLocalCarrier install ImportJson error: ' . json_encode(error_get_last()));
            return false;
        }

        $result = $resultHooks && $resultInstallTable && $resultImportJson;

        if (!$result) {
            $error = error_get_last();
            PrestaShopLogger::addLog('MpLocalCarrier install error: ' . json_encode($error));
        }
        PrestaShopLogger::addLog('MpLocalCarrier install: ' . ($result ? 'OK' : 'KO'));

        return $result;
    }

    public function uninstall()
    {
        // Rimuovi la voce di menu AdminStockAdv
        $tabRepository = SymfonyContainer::getInstance()->get('prestashop.core.admin.tab.repository');
        $idTab = $tabRepository->findOneIdByClassName('AdminMpLocalCarrier');
        if ($idTab) {
            $tab = new Tab($idTab);
            $tab->delete();
        }

        $result = (int) parent::uninstall();
        PrestaShopLogger::addLog('MpLocalCarrier uninstall: ' . ($result ? 'OK' : 'KO'));

        return $result;
    }

    protected function createTable()
    {
        $filenameTable = $this->getLocalPath() . 'sql/createTableBrtCity.sql';
        $result = \MpSoft\MpLocalCarrier\Helpers\TableManagerHelper::executeQueryFromFile($filenameTable);

        if ($result) {
            $filenameInsert = $this->getLocalPath() . 'sql/insertTableBrtCity.sql';
            return \MpSoft\MpLocalCarrier\Helpers\TableManagerHelper::executeQueryFromFile($filenameInsert);
        }

        return $result;
    }

    public function getContent()
    {
        $message = '';

        if (Tools::getValue('action') == 'saveDefaultCarrier') {
            $defaultCarrier = Tools::getValue('defaultCarrier', 'Ritiro in negozio');
            Configuration::updateValue('MP_LOCAL_CARRIER_DEFAULT_CARRIER', $defaultCarrier);
            $message = "
            <div class='alert alert-success'>
                <button type='button' class='close' data-dismiss='alert' aria-hidden='true'>&times;</button>
                <strong>Successo!</strong> Impostazioni salvate con successo.
            </div>
            ";
        }

        $id_lang = (int) $this->context->language->id;
        $twig = (new GetTwigEnvironment($this->name))->load('@ModuleTwig/Module/GetContent.html.twig');
        $defaultCarrier = Configuration::get('MP_LOCAL_CARRIER_DEFAULT_CARRIER');
        $carriers = Carrier::getCarriers($id_lang);

        return $twig->render([
            'defaultCarrier' => $defaultCarrier,
            'carriers' => $carriers,
            'message' => $message
        ]);
    }

    public function getAdminLink($controller)
    {
        /** @var \Symfony\Bundle\FrameworkBundle\Routing\Router $router */
        $router = $this->get('router');

        return $router->generate('mplocalcarrier_admin_' . $controller);
    }

    public function displayCarrierIcon($id_order)
    {
        $order = new Order($id_order);
        $carrier = new Carrier($order->id_carrier);

        // Percorso dell'immagine del corriere
        $carrierImageUrl = _PS_IMG_ . 's/' . $carrier->id . '.jpg';

        // Verifica se l'immagine esiste
        if (!file_exists(_PS_IMG_DIR_ . 's/' . $carrier->id . '.jpg')) {
            $carrierImageUrl = _PS_IMG_ . 'p/404.gif';
        }

        return [
            'url' => $carrier->url,
            'name' => $carrier->name,
            'image' => $carrierImageUrl,
        ];
    }

    public static function getIdCarrierByName($name)
    {
        $pfx = _DB_PREFIX_;
        $name = str_replace("'", "''", $name);
        $name = pSQL($name);
        $query = "SELECT id_carrier FROM {$pfx}carrier WHERE name = '{$name}' AND deleted = 0";
        $result = Db::getInstance()->getValue($query);

        return (int) $result;
    }

    // --- HOOKS ---

    public function hookActionOrderGridDefinitionModifier($params)
    {
        $id_lang = (int) $this->context->language->id;
        $choices = [];
        /** @var PrestaShop\PrestaShop\Core\Grid\Definition\GridDefinition */
        $definition = $params['definition'];

        $columns = $definition->getColumns();

        // Aggiungi colonna HTML per il corriere
        $columnCarrier = new HtmlColumn('id_local_carrier');
        $columnCarrier
            ->setName($this->l('Corriere'))
            ->setOptions([
                'field' => 'id_carrier',
                'sortable' => false,
                'clickable' => false,
                'alignment' => 'left',
                'attr' => [
                    'class' => 'pointer',
                ],
            ]);

        $columns->addAfter('id_order', $columnCarrier);

        // Prepara le scelte per il filtro dropdown
        $carriers = Carrier::getCarriers($id_lang);
        foreach ($carriers as $carrier) {
            $choices[$carrier['name']] = $carrier['name'];
        }

        // Aggiungi filtro dropdown per il corriere
        $definition->getFilters()->add(
            (new Filter('id_carrier', ChoiceType::class))
                ->setTypeOptions([
                    'required' => false,
                    'choices' => $choices,
                    'placeholder' => $this->l('-- Tutti i corrieri --'),
                ])
                ->setAssociatedColumn('id_carrier')
        );
    }

    public function hookActionOrderGridDataModifier($params)
    {
        /** @var int */
        $id_lang = (int) Context::getContext()->language->id;
        /** @var PrestaShop\PrestaShop\Core\Grid\Data\GridData */
        $gridData = $params['data'];

        // Ottieni le righe come array modificabile
        $records = $gridData->getRecords()->all();
        $modifiedRecords = [];

        // Modifica ogni riga
        foreach ($records as $record) {
            $iconHtml = '';
            $id_order = $record['id_order'];
            $order = new Order($id_order);
            if (!Validate::isLoadedObject($order)) {
                $iconHtml = "<i class='material-icons'>error</i>";
            } else {
                $carrier = new Carrier($order->id_carrier, $id_lang);
                if (!Validate::isLoadedObject($carrier)) {
                    $iconHtml = "<i class='material-icons'>error</i>";
                } else {
                    $url = str_replace('@', $id_order, $carrier->url);
                    $image = _PS_IMG_ . 's/' . $carrier->id . '.jpg';
                    $name = $carrier->name;

                    $iconHtml = sprintf(
                        "
                        <a href='%s' target='_blank'>
                            <img src='%s' alt='%s' title='%s' style='max-width:50px; margin-right:10px;'/>
                        </a>
                    ",
                        htmlspecialchars($url),
                        $image,
                        htmlspecialchars($name),
                        htmlspecialchars($name),
                    );
                }
            }

            $record['id_carrier'] = $iconHtml;
            $modifiedRecords[] = $record;
        }

        // Ricrea la collection con i dati modificati
        $recordsCollection = new PrestaShop\PrestaShop\Core\Grid\Record\RecordCollection($modifiedRecords);

        // Usa reflection per modificare i records (GridData non ha setter pubblici)
        $reflection = new \ReflectionClass($gridData);
        $property = $reflection->getProperty('records');
        $property->setAccessible(true);
        $property->setValue($gridData, $recordsCollection);
    }

    public function hookActionOrderGridQueryBuilderModifier($params)
    {
        /** @var Doctrine\DBAL\Query\QueryBuilder $searchQueryBuilder */
        $searchQueryBuilder = $params['search_query_builder'];

        // Aggiungi il campo id_carrier alla SELECT (sempre, non solo quando si filtra)
        $searchQueryBuilder->addSelect('o.id_carrier');

        // Aggiungi questa riga per modificare anche la query di conteggio
        $countQueryBuilder = $params['count_query_builder'] ?? null;

        /** @var PrestaShop\PrestaShop\Core\Search\Filters\OrderFilters $searchCriteria */
        $searchCriteria = $params['search_criteria'];

        if ($searchCriteria->getFilters()['id_carrier'] ?? false) {
            $carrierName = pSQL($searchCriteria->getFilters()['id_carrier']);
            $table = _DB_PREFIX_ . 'carrier';
            $db = Db::getInstance();
            $sql = "
            SELECT
                id_carrier
            FROM
                {$table}
            WHERE
                name LIKE '{$carrierName}'
            ";
            $id_carriers = $db->executeS($sql);
            if ($id_carriers) {
                $filterIdCarriers = array_column($id_carriers, 'id_carrier');
                $inFilter = $filterIdCarriers;
            } else {
                $inFilter = [0];
            }

            // Applica il filtro alla query principale
            $searchQueryBuilder->andWhere('o.id_carrier IN (:id_carriers)');
            $searchQueryBuilder->setParameter('id_carriers', $inFilter, \Doctrine\DBAL\Connection::PARAM_INT_ARRAY);

            // Applica lo stesso filtro alla query di conteggio
            if ($countQueryBuilder !== null) {
                $countQueryBuilder->andWhere('o.id_carrier IN (:id_carriers)');
                $countQueryBuilder->setParameter('id_carriers', $inFilter, \Doctrine\DBAL\Connection::PARAM_INT_ARRAY);
            }
        }
    }

    /**
     * Caricamento media backend.
     */
    public function hookActionAdminControllerSetMedia($params)
    {
        // TODO
    }

    public function hookActionFrontControllerSetMedia($params)
    {
        $controller = Context::getContext()->controller->php_self;
        $select2Path = $this->getPathUri() . '/views/assets/components/select-2/';
        if ($controller == 'order') {
            $this->context->controller->registerStylesheet('select2-css', $select2Path . 'select-2.min.css');
            $this->context->controller->registerStylesheet('select2-css-bootstrap', $select2Path . 'select-2.bs.min.css');
            $this->context->controller->registerJavascript('select2-js', $select2Path . 'select-2.min.js');
        }
    }

    public function hookActionCarrierProcess($params)
    {
        return "<div class='box-danger'>Hook Action Carrier Process</div>";
    }

    public function hookActionFilterDeliveryOptionList($params)
    {
        // $params['delivery_option_list'] contiene l'elenco dei corrieri disponibili
        if (!isset($params['delivery_option_list']) || !is_array($params['delivery_option_list'])) {
            return;
        }
        // Ottieni l'indirizzo di consegna
        $cart = $params['cart'];
        $default_carrier = $this->getDefaultCarrier();
        $id_address = $cart->id_address_delivery;
        $address = new Address($id_address);
        $carriers = ModelCarrierBrtLocalita::getCarriersByAddress($address);

        // Per ogni corriere nella lista
        foreach ($params['delivery_option_list'] as $id_address => &$delivery_carriers) {
            foreach ($delivery_carriers as $key => &$carrier) {
                // recupera l'ID del corriere
                $id_carrier = (int) str_replace(',', '', $key);
                // Verifica se questo corriere deve essere mostrato per questa località
                $matchCarrier = new Carrier($id_carrier);
                $matchCarrierName = $matchCarrier->name;
                $deleted = (int) $matchCarrier->deleted;

                if ($matchCarrierName == $default_carrier && !$deleted) {
                    continue;
                }

                if (in_array($matchCarrierName, $carriers) && !$deleted) {
                    continue;
                }

                // Se non deve essere mostrato, e non è il corriere di default, rimuovilo dalla lista
                unset($params['delivery_option_list'][$id_address][$key]);
            }
        }
    }

    private function getDefaultIdCarrier()
    {
        $carrier = Configuration::get('MP_LOCAL_CARRIER_DEFAULT_CARRIER');
        if ($carrier) {
            return self::getIdCarrierByName($carrier);
        }

        return 0;
    }

    private function getDefaultCarrier()
    {
        $carrier = Configuration::get('MP_LOCAL_CARRIER_DEFAULT_CARRIER');
        if ($carrier) {
            return $carrier;
        }

        return '';
    }

    private function shouldShowCarrier($carriers, $id_carrier)
    {
        foreach ($carriers as $carrier) {
            $id_current_carrier = self::getIdCarrierByName($carrier);
            if ($id_current_carrier == $id_carrier) {
                return true;
            }
        }

        return false;
    }
}
