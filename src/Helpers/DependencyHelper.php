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

use Doctrine\ORM\EntityManagerInterface;
use PrestaShop\PrestaShop\Adapter\LegacyContext;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RouterInterface;
class DependencyHelper
{
    /** @var string */
    protected $pfx;

    /** @var  \Symfony\Component\DependencyInjection\ContainerInterface */
    protected $container;

    /** @var  \Doctrine\DBAL\Connection */
    protected $connection;

    /** @var \PrestaShop\PrestaShop\Adapter\LegacyContext */
    protected $context;

    /** @var  \Symfony\Component\Routing\RouterInterface */
    protected $router;

    /** @var \Doctrine\ORM\EntityManagerInterface */
    protected $entityManager;

    /** @var int */
    protected $id_lang;

    /** @var int */
    protected $id_shop;

    /** @var int */
    protected $id_currency;

    /** @var int */
    protected $id_warehouse;

    /** @var \PrestaShop\PrestaShop\Core\Localization\Locale */
    protected $locale;

    /** @var \Twig\Environment */
    protected $twig;

    public function __construct()
    {
        /** @var string */
        $this->pfx = _DB_PREFIX_;
        /** @var  \Symfony\Component\DependencyInjection\ContainerInterface */
        $container = \PrestaShop\PrestaShop\Adapter\SymfonyContainer::getInstance();
        $this->container = $container;
        /** @var  \Doctrine\DBAL\Connection */
        $this->connection = $container->get('doctrine.dbal.default_connection');
        /** @var \PrestaShop\PrestaShop\Adapter\LegacyContext */
        $this->context = $container->get('prestashop.adapter.legacy.context');
        /** @var \Symfony\Component\Routing\RouterInterface */
        $this->router = $container->get('router');
        /** @var \Doctrine\ORM\EntityManagerInterface $entityManager */
        $this->entityManager = $container->get('doctrine.orm.entity_manager');
        /** @var int */
        $this->id_lang = (int) $this->context->getContext()->language->id;
        /** @var int */
        $this->id_shop = (int) $this->context->getContext()->shop->id;
        /** @var int */
        $this->id_currency = (int) $this->context->getContext()->currency->id;
        /** @var int */
        $this->id_warehouse = (int) \Configuration::get("MPSTOCKADV_DEFAULT_WAREHOUSE");
        /** @var \PrestaShop\PrestaShop\Core\Localization\Locale */
        $this->locale = \Tools::getContextLocale($this->context->getContext());
        /** @var \Twig\Environment */
        $this->twig = $container->get('twig');
    }

    public function getPrefix()
    {
        return $this->pfx;
    }

    public function getContainer()
    {
        return $this->container;
    }

    public function getConnection(): \Doctrine\DBAL\Connection
    {
        return $this->connection;
    }

    public function getContext(): \Context
    {
        return $this->context->getContext();
    }

    public function getRouter(): RouterInterface
    {
        return $this->router;
    }

    public function getEntityManager(): EntityManagerInterface
    {
        return $this->entityManager;
    }

    public function getIdLang()
    {
        return (int) $this->id_lang;
    }

    public function getIdShop()
    {
        return (int) $this->id_shop;
    }

    public function getIdCurrency()
    {
        return (int) $this->id_currency;
    }

    public function getIdWarehouse()
    {
        return (int) $this->id_warehouse;
    }

    public function getTwigEnvironment()
    {
        return $this->twig;
    }

    public function getTableName($tablename)
    {
        if (!preg_match('/^' . $this->pfx . '/', $tablename)) {
            return "{$this->pfx}$tablename";
        }

        return $tablename;
    }

    public function getCarriers()
    {
        $connection = $this->getConnection();
        $table = _DB_PREFIX_ . 'carrier';
        $query = "
            SELECT
                *
            FROM
                {$table}
            WHERE
                active = 1 AND deleted = 0
            ORDER BY
                name ASC";
        $stmt = $connection->prepare($query);
        $result = $stmt->executeQuery();
        $result = $result->fetchAllAssociative();

        return $result;
    }

    public function getCountries($id_lang = null)
    {
        if (null === $id_lang) {
            $id_lang = $this->getIdLang();
        }
        $connection = $this->getConnection();
        $table = _DB_PREFIX_ . 'country';
        $query = "
            SELECT
                a.*, b.name
            FROM
                {$table} a
            INNER JOIN
                {$table}_lang b ON a.id_country = b.id_country
            WHERE
                a.active = 1
                AND b.id_lang = {$id_lang}
                AND a.iso_code='it'
            ORDER BY
                a.iso_code ASC";
        $stmt = $connection->prepare($query);
        $result = $stmt->executeQuery();
        $result = $result->fetchAllAssociative();

        return $result;
    }

    public function getStates()
    {
        $connection = $this->getConnection();
        $table = _DB_PREFIX_ . 'state';
        $country = _DB_PREFIX_ . 'country';
        $query = "
            SELECT
                *
            FROM
                {$table}
            WHERE
                active = 1
                AND id_country in 
                (
                    SELECT id_country
                    FROM {$country}
                    WHERE active=1
                    AND iso_code='it'
                )
            ORDER BY
                name ASC";
        $stmt = $connection->prepare($query);
        $result = $stmt->executeQuery();
        $result = $result->fetchAllAssociative();

        return $result;
    }
}