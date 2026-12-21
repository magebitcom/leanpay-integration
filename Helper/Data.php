<?php

declare(strict_types=1);

namespace Leanpay\Payment\Helper;

use Exception;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Model\Product\Attribute\Source\Status;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Magento\CatalogInventory\Helper\Stock;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable;
use Magento\Framework\EntityManager\MetadataPool;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Model\Order;
use Magento\Store\Model\ScopeInterface;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Quote\Model\Quote\Item as QuoteItem;
use Magento\Sales\Api\Data\OrderItemInterface;
use Magento\Framework\Exception\NotFoundException;
use Magento\Framework\Encryption\EncryptorInterface;
use Leanpay\Payment\Model\InstallmentProductRepository;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Store\Model\StoreManagerInterface;

class Data extends AbstractHelper
{

    public const LEANPAY_BASE_URL = 'https://app.leanpay.si/';
    public const LEANPAY_BASE_URL_HR = 'https://app.leanpay.hr/';
    public const LEANPAY_BASE_URL_DEV = 'https://stage-app.leanpay.si/';
    public const LEANPAY_BASE_URL_DEV_HR = 'https://lapp.leanpay.hr/';
    public const LEANPAY_BASE_URL_RO = 'https://app.leanpay.ro/';
    public const LEANPAY_BASE_URL_DEV_RO = 'https://stage-app.leanpay.ro/';


    public const LEANPAY_CONFIG_CURRENCY = 'payment/leanpay/leanpay_currency';
    public const LEANPAY_CONFIG_API_ENDPOINT_TYPE = 'payment/leanpay/api_endpoint_type';
    public const LEANPAY_CONFIG_RON_ONLY_MODE = 'payment/leanpay/ron_only_mode';

    public const API_ENDPOINT_SLOVENIA = 'SLO';
    public const API_ENDPOINT_ROMANIA = 'RON';
    public const API_ENDPOINT_CROATIA = 'CRO';
    public const API_ALLOWED_METHODS = [
        Data::API_ENDPOINT_CROATIA,
        Data::API_ENDPOINT_ROMANIA,
        Data::API_ENDPOINT_SLOVENIA
    ];
    /**
     *  Post Token URL
     *
     * http://static.leanpay.com/api-docs/docs.html#integration-steps-request-token-post
     */
    public const LEANPAY_TOKEN_URL = 'vendor/token';

    /**
     * Post checkout URL
     *
     * http://static.leanpay.com/api-docs/docs.html#integration-steps-checkout-page-post
     */
    public const LEANPAY_CHECKOUT_URL = 'vendor/checkout';

    public const LEANPAY_ALLOWED_BASE_URL = [
        self::API_ENDPOINT_SLOVENIA => self::LEANPAY_BASE_URL,
        self::API_ENDPOINT_CROATIA => self::LEANPAY_BASE_URL_HR,
        self::API_ENDPOINT_ROMANIA => self::LEANPAY_BASE_URL_RO
    ];
    public const LEANPAY_ALLOWED_BASE_URL_DEV = [
        self::API_ENDPOINT_SLOVENIA => self::LEANPAY_BASE_URL_DEV,
        self::API_ENDPOINT_CROATIA => self::LEANPAY_BASE_URL_DEV_HR,
        self::API_ENDPOINT_ROMANIA => self::LEANPAY_BASE_URL_DEV_RO
    ];


    /**
     * Leanpay installment URL
     *
     * https://docs.leanpay.com/api-integracija/API/custom/installment-plans-credit-calculation
     */
    public const LEANPAY_INSTALLMENT_URL_DEV = [
        'SLO' => 'https://stage-app.leanpay.si/vendor/installment-plans',
        'CRO' => 'https://lapp.leanpay.hr/vendor/installment-plans',
        'RON' => 'https://stage-app.leanpay.ro/vendor/installment-plans',
    ];


    /**
     * Leanpay installment URL
     *
     * https://docs.leanpay.com/api-integracija/API/custom/installment-plans-credit-calculation
     */
    public const LEANPAY_INSTALLMENT_URL = [
        'SLO' => 'https://app.leanpay.si/vendor/installment-plans',
        'HRK' => 'https://app.leanpay.hr/vendor/installment-plans',
        'RON' => 'https://app.leanpay.ro/vendor/installment-plans'
    ];

    /**
     * Leanpay Magento 2 base url in config
     */
    public const LEANPAY_CONFIG_BASE_URL = 'payment/leanpay/leanpay_base_url';

    /**
     * Leanpay Magento 2 base_dev url in config
     */
    public const LEANPAY_CONFIG_BASE_URL_DEV = 'payment/leanpay/leanpay_base_url_dev';

    /**
     * Leanpay Magento 2 api key path in Database
     */
    public const LEANPAY_API_CONFIG_API_KEY_PATH = 'payment/leanpay/api_key';

    /**
     * Leanpay Magento 2 secret word path in Database
     */
    public const LEANPAY_API_CONFIG_SECRET_WORD_PATH = 'payment/leanpay/api_secret';

    /**
     * Leanpay Magento 1 description path in Database
     */
    public const LEANPAY_CONFIG_INSTRUCTIONS_PATH = 'payment/leanpay/instructions';

    /**
     * Leanpay Magento 1 secret word path in Database
     */
    public const LEANPAY_CONFIG_MODE_PATH = 'payment/leanpay/mode';

    /**
     * Leanpay is active configuration path
     */
    public const LEANPAY_IS_ACTIVE_PATH = 'payment/leanpay/active';

    /**
     * Successful redirect url
     */
    public const LEANPAY_SUCCESS_URL = 'leanpay/checkout/success';

    /**
     * Error redirect url
     */
    public const LEANPAY_ERROR_URL = 'leanpay/checkout/failure';

    /**
     * Magento Checkout url for redirect after failure
     */
    public const LEANPAY_MAGENTO_CHECKOUT_URL = 'payment/leanpay/checkout_url';

    /**
     * Magento Checkout url for redirect after failure
     */
    public const LEANPAY_MAGENTO_CHECKOUT_URL_A = 'payment/leanpay/checkout_url';

    /**
     * Mode types
     */
    public const LEANPAY_API_MODE_DEV = 'DEV_MODE';
    public const LEANPAY_API_MODE_LIVE = 'LIVE_MODE';

    /**
     * Multiple financing
     */
    public const LEANPAY_PROMOS_MFP_PRODUCT_NAME = 'leanpay_promos/mfp/product_name';
    public const LEANPAY_PROMOS_MFP_START_DATE = 'leanpay_promos/mfp/start_date';
    public const LEANPAY_PROMOS_MFP_END_DATE = 'leanpay_promos/mfp/end_date';
    public const LEANPAY_PROMOS_MFP_CART_SIZE = 'leanpay_promos/mfp/cart_size';
    public const LEANPAY_PROMOS_MFP_COUNTRY = 'leanpay_promos/mfp/product_country';

    /**
     * Leanpay color theme path
     */
    public const LEANPAY_COLOR_THEME_PATH = 'payment/leanpay_installment/color_theme';

    /**
     * Leanpay font override config path
     */
    public const LEANPAY_USE_FONT_PATH = 'payment/leanpay_installment/use_leanpay_font';

    public const LEANPAY_COLOR_THEME = [
        'default' => [
            'text_primary' => '#FFFFFF',
            'text_secondary' => '#FFFFFF',
            'text_dropdown' => '#767676',
            'text_price' => '#333333',
            'text_link' => '#333333',
            'text_plp' => '#EB5A7A',
            'bg_primary' => '#EB5A7A',
            'bg_secondary' => '#EB5A7A',
            'bg_dropdown' => '#FFFFFF',
            'bg_light' => '#F8ACB6',
            'bg_plp' => '#EB5A7A1A',
            'icons' => 'default',
        ],
        'orange' => [
            'text_primary' => '#FFFFFF',
            'text_secondary' => '#FFFFFF',
            'text_dropdown' => '#767676',
            'text_price' => '#333333',
            'text_link' => '#333333',
            'text_plp' => '#F58466',
            'bg_primary' => '#F58466',
            'bg_secondary' => '#F58466',
            'bg_dropdown' => '#FFFFFF',
            'bg_light' => '#FAC1B2',
            'bg_plp' => '#F584661A',
            'icons' => 'orange',
        ],
        'light' => [
            'text_primary' => '#383838',
            'text_secondary' => '#FFFFFF',
            'text_dropdown' => '#767676',
            'text_price' => '#333333',
            'text_link' => '#333333',
            'text_plp' => '#383838',
            'bg_primary' => '#F5F5F5',
            'bg_secondary' => '#383838',
            'bg_dropdown' => '#FFFFFF',
            'bg_light' => '#DDDDDD',
            'bg_plp' => '#F5F5F5',
            'icons' => 'light',
        ],
        'dark' => [
            'text_primary' => '#FFFFFF',
            'text_secondary' => '#000000',
            'text_dropdown' => '#C3C3C3',
            'text_price' => '#FFFFFF',
            'text_link' => '#FFFFFF',
            'text_plp' => '#DDDDDD',
            'bg_primary' => '#404040',
            'bg_secondary' => '#FFFFFF',
            'bg_dropdown' => '#111111',
            'bg_light' => '#404040',
            'bg_plp' => '#FFFFFF2B',
            'icons' => 'dark',
        ],
    ];

    /**
     * Leanpay responses from api
     *
     * @var array
     */
    protected $responseMap = [
        'PENDING' => Order::STATE_PENDING_PAYMENT,
        'SUCCESS' => Order::STATE_PROCESSING,
        'CANCELED' => Order::STATE_CANCELED,
        'EXPIRED' => Order::STATE_CANCELED
    ];

    /**
     * @var EncryptorInterface
     */
    private $encryptor;

    /**
     * @var DateTime
     */
    private $dateTime;

    /**
     * @var ResourceConnection
     */
    private $connection;

    private $catalogCategoryFactory;

    /**
     * @var ScopeConfigInterface
     */
    protected $scopeConfig;

    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;
    private InstallmentProductRepository $installmentProductRepository;
    private SearchCriteriaBuilder $searchCriteriaBuilder;

    /**
     * @var TimezoneInterface
     */
    private $localeDate;

    /**
     * Category attributes needed to resolve a category-level promotion
     */
    private const CATEGORY_PROMOTION_ATTRIBUTES = [
        'leanpay_category_financing_product_value',
        'leanpay_category_priority',
        'leanpay_category_time_based',
        'leanpay_category_start_date',
        'leanpay_category_end_date',
        'leanpay_category_vendor_code',
        'leanpay_category_exclusive_inclusive'
    ];

    /**
     * Product attributes needed to resolve a product-level promotion
     */
    private const PRODUCT_PROMOTION_ATTRIBUTES = [
        'leanpay_product_vendor_code',
        'leanpay_product_exclusive_inclusive',
        'leanpay_product_priority',
        'leanpay_product_time_based',
        'leanpay_product_start_date',
        'leanpay_product_end_date'
    ];

    /**
     * Per-request cache: configurable product ID => its lowest-priced variants
     *
     * @var array
     */
    private $listingVariants = [];

    /**
     * @var ProductCollectionFactory
     */
    private $productCollectionFactory;

    /**
     * @var MetadataPool
     */
    private $metadataPool;

    /**
     * @var Stock
     */
    private $stockHelper;

    /**
     * Per-request cache: product ID => category IDs
     *
     * @var array
     */
    private $productCategoryIds = [];

    /**
     * Per-request cache: store ID => category ID => loaded category (or null when not found)
     *
     * @var array
     */
    private $promotionCategories = [];

    /**
     * Data constructor.
     *
     * @param Context $context
     * @param EncryptorInterface $encryptor
     */
    public function __construct(
        Context                      $context,
        EncryptorInterface           $encryptor,
        DateTime                     $dateTime,
        ResourceConnection           $connection,
        CollectionFactory            $categoryCollectionFactory,
        StoreManagerInterface        $storeManager,
        ScopeConfigInterface         $scopeConfig,
        InstallmentProductRepository $installmentProductRepository,
        SearchCriteriaBuilder        $searchCriteriaBuilder,
        TimezoneInterface            $localeDate,
        ProductCollectionFactory     $productCollectionFactory,
        MetadataPool                 $metadataPool,
        Stock                        $stockHelper
    )
    {
        $this->connection = $connection;
        $this->dateTime = $dateTime;
        $this->encryptor = $encryptor;
        $this->catalogCategoryFactory = $categoryCollectionFactory;
        $this->storeManager = $storeManager;
        $this->scopeConfig = $scopeConfig;
        $this->installmentProductRepository = $installmentProductRepository;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
        $this->localeDate = $localeDate;
        $this->productCollectionFactory = $productCollectionFactory;
        $this->metadataPool = $metadataPool;
        $this->stockHelper = $stockHelper;
        parent::__construct($context);
    }

    public function getStoreId(): int
    {
        return (int)$this->storeManager->getStore()->getId();
    }

    public function getCurrencyType(): string
    {
        $currencyType = $this->scopeConfig->getValue(
            self::LEANPAY_CONFIG_CURRENCY,
            ScopeInterface::SCOPE_STORE,
            $this->getStoreId()
        );

        if (!$currencyType) {
            $currencyType = 'EUR';
        }

        return (string)$currencyType;
    }

    /**
     * @return string
     */
    public function getBaseUrl(): string
    {
        $currencyType = $this->getApiType();

        if ($this->getEnvironmentMode() == self::LEANPAY_API_MODE_LIVE) {
            return (string)self::LEANPAY_ALLOWED_BASE_URL[$currencyType];
        }

        return (string)self::LEANPAY_ALLOWED_BASE_URL_DEV[$currencyType];
    }

    /**
     * Check if method is active for a store, the current store by default
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isActive(?int $storeId = null): bool
    {
        return (bool)$this->scopeConfig->getValue(
            self::LEANPAY_IS_ACTIVE_PATH,
            ScopeInterface::SCOPE_STORE,
            $storeId ?? $this->getStoreId()
        );
    }

    /**
     * Get Leanpay api key
     *
     * @return string
     */
    public function getLeanpayApiKey(): string
    {
        return (string)$this->encryptor->decrypt(
            $this->scopeConfig->getValue(
                self::LEANPAY_API_CONFIG_API_KEY_PATH,
                ScopeInterface::SCOPE_STORE,
                $this->getStoreId()
            )
        );
    }

    /**
     * Get Leanpay api type
     *
     * @return string
     */
    public function getApiType(): string
    {
        return (string)$this->scopeConfig->getValue(
            self::LEANPAY_CONFIG_API_ENDPOINT_TYPE,
            ScopeInterface::SCOPE_STORE,
            $this->getStoreId()
        );
    }

    /**
     * Check if RON-only mode is enabled
     *
     * Active only for the Romanian (RON) plugin. When enabled, amounts are used
     * directly in RON without conversion through EUR, so no EUR allowed currency
     * or RON to EUR currency rate is required.
     *
     * @return bool
     */
    public function isRonOnlyMode(): bool
    {
        return $this->getApiType() === self::API_ENDPOINT_ROMANIA
            && $this->scopeConfig->isSetFlag(
                self::LEANPAY_CONFIG_RON_ONLY_MODE,
                ScopeInterface::SCOPE_STORE,
                $this->getStoreId()
            );
    }

    /**
     * Get leanpay instructions
     *
     * @return string
     */
    public function getInstructions(): string
    {
        return (string)$this->scopeConfig->getValue(
            self::LEANPAY_CONFIG_INSTRUCTIONS_PATH,
            ScopeInterface::SCOPE_STORE,
            $this->getStoreId()
        );
    }

    /**
     * Convert leanpay api status to magento order status
     *
     * @param string $status
     *
     * @return string
     * @throws NotFoundException
     */
    public function convertLeanpayStatusToMagento($status): string
    {
        if (!isset($this->responseMap[$status])) {
            throw new NotFoundException(__('Can\'t Find {$status} status'));
        }

        return $this->responseMap[$status];
    }

    /**
     * Get leanpay server
     *
     * @return string
     */
    public function getCheckoutUrl(): string
    {
        return $this->getBaseUrl() . self::LEANPAY_CHECKOUT_URL;
    }

    /**
     * Generate token
     *
     * @param string $leanPayTransactionId
     * @param string $vendorTransactionId
     * @param float $amount
     * @param string $responseStatus
     *
     * @return string
     */
    public function generateMD5Secret($leanPayTransactionId, $vendorTransactionId, $amount, $responseStatus): string
    {
        $string = $leanPayTransactionId === null ? 'null' : $leanPayTransactionId;
        $string .= $vendorTransactionId;
        $string .= md5($this->getSecretWord());
        $string .= number_format($amount, 2, '.', '');
        $string .= $responseStatus;

        return md5($string);
    }

    /**
     * Get token URL
     *
     * @return string
     */
    public function getTokenUrl(): string
    {
        return $this->getBaseUrl() . self::LEANPAY_TOKEN_URL;
    }

    /**
     * Get secret word from DB
     *
     * @return string
     */
    private function getSecretWord(): string
    {
        return (string)$this->encryptor->decrypt(
            $this->scopeConfig->getValue(
                self::LEANPAY_API_CONFIG_SECRET_WORD_PATH,
                ScopeInterface::SCOPE_STORE,
                $this->getStoreId()
            )
        );
    }

    /**
     * Get environment mode
     *
     * @return string
     */
    private function getEnvironmentMode(): string
    {
        return (string)$this->scopeConfig->getValue(
            self::LEANPAY_CONFIG_MODE_PATH,
            ScopeInterface::SCOPE_STORE,
            $this->getStoreId()
        );
    }

    /**
     * @return string
     */
    public function getCountryCode(): string
    {
        return (string)$this->scopeConfig->getValue(
            self::LEANPAY_PROMOS_MFP_COUNTRY,
            ScopeInterface::SCOPE_STORE,
            $this->getStoreId()
        );
    }

    /**
     * Get Magento Checkout URL
     *
     * @return string
     */
    public function getMagentoCheckoutUrl(): string
    {
        return (string)$this->scopeConfig->getValue(
            self::LEANPAY_MAGENTO_CHECKOUT_URL,
            ScopeInterface::SCOPE_STORE,
            $this->getStoreId()
        );
    }

    /**
     * Get installment URL
     *
     * @return string
     */
    public function getInstallmentURL(): array
    {
        if ($this->getEnvironmentMode() == self::LEANPAY_API_MODE_LIVE) {
            return self::LEANPAY_INSTALLMENT_URL;
        }

        return self::LEANPAY_INSTALLMENT_URL_DEV;
    }

    /**
     * Get store url
     *
     * @param string $route
     * @param array $params
     *
     * @return string
     */
    public function createUrl($route, $params = []): string
    {
        return $this->_getUrl($route, $params);
    }

    /**
     * Get leanpay config data
     *
     * @param string $value
     *
     * @return mixed
     */
    public function getConfigData(string $value)
    {
        return $this->scopeConfig->getValue(
            "payment/leanpay/{$value}",
            ScopeInterface::SCOPE_STORE,
            $this->getStoreId()
        );
    }

    /**
     * Check can I use
     *
     * @param string $country
     *
     * @return bool
     */
    public function canUseForCountry(string $country): bool
    {
        if ($this->getConfigData('billing_allowspecific') == 1) {
            $availableCountries = explode(',', $this->getConfigData('billing_specificcountry'));

            if (!in_array($country, $availableCountries)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Gets all unique api keys
     *
     * @return array
     */
    public function getAllLeanpayApiKeys(): array
    {
        $apiKeys = [];
        $stores = $this->storeManager->getStores();

        foreach ($stores as $store) {
            $apiKey = (string)$this->encryptor->decrypt(
                $this->scopeConfig->getValue(
                    self::LEANPAY_API_CONFIG_API_KEY_PATH,
                    ScopeInterface::SCOPE_STORE,
                    $store->getId()
                )
            );

            if (!in_array($apiKey, $apiKeys)) {
                $endpointType = $this->scopeConfig->getValue(
                    self::LEANPAY_CONFIG_API_ENDPOINT_TYPE,
                    ScopeInterface::SCOPE_STORE,
                    $store->getId()
                );
                $apiKeys[$endpointType] = ['key' => $apiKey, 'store_id' => $store->getId()];
            }
        }

        return $apiKeys;
    }

    /**
     * Get Leanpay Promos Name
     *
     * @return string
     */
    public function getLeanpayPromosMFPName(int $storeId = 0): string
    {
        if ($storeId) {
            return (string)$this->scopeConfig->getValue(
                self::LEANPAY_PROMOS_MFP_PRODUCT_NAME,
                ScopeInterface::SCOPE_STORE,
                $storeId
            );
        }

        return (string)$this->scopeConfig->getValue(self::LEANPAY_PROMOS_MFP_PRODUCT_NAME);
    }

    /**
     * Get Leanpay Promos Start Date
     *
     * @param int $storeId
     * @return string
     */
    public function getLeanpayPromosMFPStartDate(int $storeId = 0): string
    {
        if ($storeId) {
            return (string)$this->scopeConfig->getValue(
                self::LEANPAY_PROMOS_MFP_START_DATE,
                ScopeInterface::SCOPE_STORE,
                $storeId
            );
        }

        return (string)$this->scopeConfig->getValue(self::LEANPAY_PROMOS_MFP_START_DATE);
    }

    /**
     * Get Leanpay Promos End Date
     *
     * @param int $storeId
     * @return string
     */
    public function getLeanpayPromosMFPEndDate(int $storeId = 0): string
    {
        if ($storeId) {
            return (string)$this->scopeConfig->getValue(
                self::LEANPAY_PROMOS_MFP_END_DATE,
                ScopeInterface::SCOPE_STORE,
                $storeId
            );
        }

        return (string)$this->scopeConfig->getValue(self::LEANPAY_PROMOS_MFP_END_DATE);
    }

    /**
     * Get Leanpay Promos Cart Size
     *
     * @return string
     */
    public function getLeanpayPromosMFPCartSize(int $storeId = 0): string
    {
        if ($storeId) {
            return (string)$this->scopeConfig->getValue(
                self::LEANPAY_PROMOS_MFP_CART_SIZE,
                ScopeInterface::SCOPE_STORE,
                $storeId
            );
        }

        return (string)$this->scopeConfig->getValue(self::LEANPAY_PROMOS_MFP_CART_SIZE);
    }

    /**
     * Get Leanpay Promos vendor code by selected product name
     *
     * @return string
     */
    public function getLeanpayPromosVendorCode(): string
    {
        $storeId = (int)$this->storeManager->getStore()->getId();

        return $this->getLeanpayPromosMFPName($storeId);
    }

    public function getProductPromoCode(?ProductInterface $product = null)
    {
        if (!$product) {
            return '';
        }

        $data = [];
        $data[] = $product;

        return $this->getPromoCode($data);
    }

    /**
     * Resolve the promotion for a selected variant of a composite product the same way
     * checkout does: the variant's own promotion wins, the parent product is the fallback
     *
     * @param ProductInterface|null $product
     * @param ProductInterface|null $variant
     * @return string
     */
    public function getVariantPromoCode(?ProductInterface $product, ?ProductInterface $variant = null): string
    {
        if ($variant && $variantMatch = $this->validateProduct([$variant])) {
            return $variantMatch;
        }

        return $this->getProductPromoCode($product);
    }


    /**
     * Need to be able to validate and undestand correct rule
     *
     * @return bool
     */
    public function getPromoCode($handler): string
    {
        if ((!$handler instanceof OrderInterface && !$handler instanceof CartInterface && !$handler instanceof Quote) xor is_array($handler)) {
            return '';
        }

        if ($productMatch = $this->validateProduct($handler)) {
            return $productMatch;
        }

        if ($categoryMatch = $this->validateCategory($handler)) {
            return $categoryMatch;
        }

        if ($this->validateGlobal($handler)) {
            return $this->getLeanpayPromosVendorCode();
        }

        return '';
    }

    /**
     * @param $handler
     * @return string
     */
    private function validateProduct($handler)
    {
        $validOption = [];
        $result = '';
        $productCount = 0;
        $allSame = true;
        $incluse = 0;

        if (($handler instanceof OrderInterface || $handler instanceof CartInterface) xor is_array($handler)) {
            if (is_array($handler)) {
                $items = $handler;
            } else {
                $items = $handler->getItems();
            }

            foreach ($items as $item) {
                if (is_array($handler)) {
                    $product = $item;
                } else {
                    if ($item->getParentItem()) {
                        continue;
                    }

                    $product = $this->resolvePromotionProduct($item, $items);
                }

                $productCount++;

                if (!$product instanceof ProductInterface) {
                    continue;
                }

                $vendorCode = $product->getData('leanpay_product_vendor_code');

                if (!$vendorCode) {
                    continue;
                }

                # Check if current product promo code is assigned to the current store api type
                if ($productInstalmments = $this->getProductInstallmentByVendorCode($vendorCode)) {
                    foreach ($productInstalmments as $productInstalmment) {
                        if ($productInstalmment->getData('country') != $this->getApiType()) {
                            continue 2;
                        }
                    }
                }

                $incluse = $product->getData('leanpay_product_exclusive_inclusive') == 'inclusive' ? 1 : 0;
                $priority = $product->getData('leanpay_product_priority');
                $isTime = $product->getData('leanpay_product_time_based');

                if (!$isTime || $this->isPromotionActive(
                        $product->getData('leanpay_product_start_date'),
                        $product->getData('leanpay_product_end_date')
                    )) {
                    $validOption[$product->getId()] = [
                        'priority' => $priority,
                        'inclusive' => $incluse,
                        'code' => $vendorCode
                    ];
                }

                if (sizeof($validOption) > 0) {
                    $allSame = true;

                    foreach ($validOption as $option) {
                        if (reset($validOption)['code'] != $option['code']) {
                            $allSame = false;
                            break;
                        }
                    }
                }
            }
        }

        if (!empty($validOption)) {
            usort($validOption, function ($a, $b) {
                return ($a['priority'] > $b['priority']) ? -1 : 1;
            });

            // checks if there are two items or more and rule have exclusive only allowed
            if ($productCount > 1 && !$incluse) {
                if (!$allSame) {
                    $validOption = [];
                }

                if ($productCount !== sizeof($validOption)) {
                    $validOption = [];
                }

                // check if there is more than 1 product with different exclusive program
                $exclusiveItems = array_filter($validOption, function ($item) {
                    return $item["inclusive"] === 0;
                });

                if (count(array_unique(array_column($exclusiveItems, 'code'))) > 1) {
                    $validOption = [];
                }
            }

            //check if two items with same priority colide
            if (sizeof($validOption) > 1 &&
                $validOption[0]['priority'] == $validOption[1]['priority'] &&
                $validOption[0]['inclusive'] == $validOption[1]['inclusive'] &&
                $validOption[0]['code'] != $validOption[1]['code']
            ) {
                $validOption = [];
            }

            foreach ($validOption as $option) {
                if ($option['inclusive']) {
                    $result = $option['code'];
                    break;
                } else {
                    $result = $option['code'];
                }
            }
        }

        return $result;
    }

    /***
     * For composite purchases (e.g. configurable products) the promotion may be
     * configured on the purchased variant instead of the parent product, so the
     * variant takes precedence when it has its own vendor code assigned.
     *
     * @param OrderItemInterface|QuoteItem $item
     * @param array $items
     * @return ProductInterface|null
     */
    private function resolvePromotionProduct($item, array $items): ?ProductInterface
    {
        $childProducts = [];

        if ($item instanceof QuoteItem) {
            foreach ($item->getChildren() as $child) {
                $childProducts[] = $child->getProduct();
            }
        } else {
            foreach ($items as $candidate) {
                if ($candidate->getParentItem() === $item) {
                    $childProducts[] = $candidate->getProduct();
                }
            }
        }

        foreach ($childProducts as $childProduct) {
            if ($childProduct && $childProduct->getData('leanpay_product_vendor_code')) {
                return $childProduct;
            }
        }

        return $item->getProduct();
    }

    /**
     * Promotion dates are entered as plain dates in the admin, so they are
     * compared against the current date in the store timezone and the end date
     * day itself is included ("Date If Time-based To (same day included)").
     *
     * @param string|null $startDate
     * @param string|null $endDate
     * @return bool
     */
    private function isPromotionActive(?string $startDate, ?string $endDate): bool
    {
        $end = strtotime((string)$endDate);

        if ($end === false) {
            return false;
        }

        $start = strtotime((string)$startDate);
        $now = strtotime($this->localeDate->date()->format('Y-m-d H:i:s'));

        return ($start === false || $start <= $now) && $now < strtotime('+1 day', $end);
    }

    /**
     * Preload category promotion data for a set of products with a constant
     * number of queries (one product-to-category lookup and one category load),
     * so product listings do not run a lookup per product card (LMM-146).
     *
     * @param array $productIds
     * @return void
     */
    public function preloadCategoryPromotions(array $productIds): void
    {
        $productIds = array_unique(array_map('intval', array_filter($productIds)));
        $missing = array_diff($productIds, array_keys($this->productCategoryIds));

        if (empty($missing)) {
            return;
        }

        foreach ($missing as $productId) {
            $this->productCategoryIds[$productId] = [];
        }

        $connection = $this->connection->getConnection();
        $select = $connection->select()
            ->from($this->connection->getTableName('catalog_category_product'), ['product_id', 'category_id'])
            ->where('product_id IN (?)', $missing);

        $categoryIds = [];

        foreach ($connection->fetchAll($select) as $row) {
            $this->productCategoryIds[(int)$row['product_id']][] = (int)$row['category_id'];
            $categoryIds[] = (int)$row['category_id'];
        }

        $this->loadPromotionCategories(array_unique($categoryIds));
    }

    /**
     * Resolve the promotion for a listing badge (LMM-151): a configurable product has no selected
     * variant there, so it shows the promotion of its lowest-priced variant and falls back to the parent
     *
     * @param ProductInterface $product
     * @return string
     */
    public function getListingPromoCode(ProductInterface $product): string
    {
        if ($product->getTypeId() === Configurable::TYPE_CODE) {
            // Resolve the variants of every product the listing preloaded at once, not per product card
            $this->preloadListingVariants(
                array_merge(array_keys($this->productCategoryIds), [(int)$product->getId()])
            );

            foreach ($this->listingVariants[(int)$product->getId()] ?? [] as $variant) {
                if ($variantMatch = $this->validateProduct([$variant])) {
                    return $variantMatch;
                }
            }
        }

        return $this->getProductPromoCode($product);
    }

    /**
     * Load the lowest-priced salable variants of a set of products with a constant number of
     * queries (one parent-to-variant lookup and one variant load with prices)
     *
     * @param array $productIds
     * @return void
     */
    private function preloadListingVariants(array $productIds): void
    {
        $productIds = array_unique(array_map('intval', array_filter($productIds)));
        $missing = array_diff($productIds, array_keys($this->listingVariants));

        if (empty($missing)) {
            return;
        }

        foreach ($missing as $productId) {
            $this->listingVariants[$productId] = [];
        }

        $connection = $this->connection->getConnection();
        $linkField = $this->metadataPool->getMetadata(ProductInterface::class)->getLinkField();
        $select = $connection->select()
            ->from(['link' => $this->connection->getTableName('catalog_product_super_link')], ['product_id'])
            ->join(
                ['parent' => $this->connection->getTableName('catalog_product_entity')],
                'parent.' . $linkField . ' = link.parent_id',
                ['parent_id' => 'entity_id']
            )
            ->where('parent.entity_id IN (?)', $missing);

        $variantParents = [];

        foreach ($connection->fetchAll($select) as $row) {
            $variantParents[(int)$row['product_id']][] = (int)$row['parent_id'];
        }

        if (empty($variantParents)) {
            return;
        }

        $variants = $this->productCollectionFactory->create()
            ->addIdFilter(array_keys($variantParents))
            ->addAttributeToSelect(self::PRODUCT_PROMOTION_ATTRIBUTES)
            ->addAttributeToFilter('status', Status::STATUS_ENABLED)
            ->addPriceData();
        $this->stockHelper->addIsInStockFilterToCollection($variants);

        $lowestPrices = [];

        foreach ($variants as $variant) {
            $price = round((float)$variant->getData('final_price'), 2);

            foreach (array_unique($variantParents[(int)$variant->getId()] ?? []) as $parentId) {
                if (!isset($lowestPrices[$parentId]) || $price < $lowestPrices[$parentId]) {
                    $lowestPrices[$parentId] = $price;
                    $this->listingVariants[$parentId] = [];
                }

                // Variants sharing the lowest price are all candidates, the first with a promotion wins
                if ($price === $lowestPrices[$parentId]) {
                    $this->listingVariants[$parentId][] = $variant;
                }
            }
        }
    }

    /**
     * Load categories (with Leanpay promotion attributes) that are not cached yet for the current store
     *
     * @param array $categoryIds
     * @return void
     */
    private function loadPromotionCategories(array $categoryIds): void
    {
        $storeId = $this->getStoreId();
        $missing = array_diff($categoryIds, array_keys($this->promotionCategories[$storeId] ?? []));

        if (empty($missing)) {
            return;
        }

        foreach ($missing as $categoryId) {
            $this->promotionCategories[$storeId][$categoryId] = null;
        }

        $categories = $this->catalogCategoryFactory->create()
            ->addIdFilter(array_values($missing))
            ->addAttributeToSelect(self::CATEGORY_PROMOTION_ATTRIBUTES)
            ->setStoreId($storeId)
            ->getItems();

        foreach ($categories as $category) {
            $this->promotionCategories[$storeId][(int)$category->getId()] = $category;
        }
    }

    /**
     * @param $handler
     * @return string
     */
    private function validateCategory($handler)
    {
        $validOption = [];
        $ids = [];

        if (($handler instanceof OrderInterface || $handler instanceof CartInterface) xor is_array($handler)) {
            if (is_array($handler)) {
                $items = $handler;
            } else {
                $items = $handler->getItems();
            }

            foreach ($items as $item) {
                $ids[] = $item->getProductId() ?? $item->getId();
            }

            if (!empty($ids)) {
                // Served from the per-request cache when a listing preloaded it, otherwise loaded in one batch
                $this->preloadCategoryPromotions($ids);

                $categoriesToCompare = [];
                foreach (array_unique(array_map('intval', $ids)) as $productId) {
                    $categoriesToCompare[] = $this->productCategoryIds[$productId] ?? [];
                }
                $categoriesToCompare = array_unique(array_merge([], ...$categoriesToCompare));
                sort($categoriesToCompare);

                $categories = [];
                foreach ($categoriesToCompare as $categoryId) {
                    if ($category = $this->promotionCategories[$this->getStoreId()][$categoryId] ?? null) {
                        $categories[] = $category;
                    }
                }

                if (!empty($categories)) {
                    foreach ($categories as $category) {
                        if (empty($category->getData('leanpay_category_vendor_code'))) {
                            continue;
                        }

                        $categoryIsTime = $category->getData('leanpay_category_time_based');
                        $categoryPriority = $category->getData('leanpay_category_priority');
                        $categoryIsExclusive = $category->getData(
                            'leanpay_category_exclusive_inclusive'
                        ) == 'inclusive' ? true : false;
                        $categoryVendorProduct = $category->getData('leanpay_category_vendor_code');

                        if (!$categoryIsTime || $this->isPromotionActive(
                            $category->getData('leanpay_category_start_date'),
                            $category->getData('leanpay_category_end_date')
                        )) {
                            $validOption[] = [
                                'priority' => $categoryPriority,
                                'inclusive' => $categoryIsExclusive,
                                'code' => $categoryVendorProduct
                            ];
                        }
                    }
                    if (!empty($validOption) && is_array($validOption)) {
                        usort($validOption, function ($a, $b) {
                            // First, sort by [inclusive], descending order (true first)
                            $inclusiveComparison = ($a['inclusive'] === $b['inclusive']) ? 0 : ($a['inclusive'] ? -1 : 1);

                            // If [inclusive] values are the same, sort by [priority], descending order
                            if ($inclusiveComparison === 0) {
                                return ($a['priority'] > $b['priority']) ? -1 : 1;
                            }

                            return $inclusiveComparison;
                        });

                        if ($validOption[0]['inclusive'] === true) {
                            return $validOption[0]['code'];
                        }

                        // check if there is more than 1 category with different exclusive program
                        $exclusiveItems = array_filter($validOption, function ($item) {
                            return $item["inclusive"] === false;
                        });

                        if (count(array_unique(array_column($exclusiveItems, 'code'))) > 1) {
                            return '';
                        }

                        //if there is an item from exclusive category and item without financing plan
                        if ($validOption[0]['inclusive'] === false && sizeof($items) !== sizeof($validOption)) {
                            return '';
                        }

                        return $validOption[0]['code'];
                    }
                }
            }
        }
    }

    /**
     * @param $handler
     * @return bool
     */
    private function validateGlobal($handler)
    {
        try {
            $storeId = (int)$this->storeManager->getStore()->getId();
            $requiredSize = $this->getLeanpayPromosMFPCartSize($storeId) ?? 0;
            $requiredDateStart = strtotime($this->getLeanpayPromosMFPStartDate($storeId));
            $requiredDateEnd = strtotime($this->getLeanpayPromosMFPEndDate($storeId));
            $currentTime = strtotime($this->dateTime->gmtDate());

            // Invalid due to date
            if ($currentTime < $requiredDateStart || $currentTime > $requiredDateEnd) {
                return false;
            }

            $amount = 0.00;

            if ($handler instanceof OrderInterface || $handler instanceof CartInterface) {
                if ($this->isRonOnlyMode()) {
                    $amount = (float) $handler->getBaseGrandTotal();
                } else {
                    $amount = (float)$handler->getStore()->getBaseCurrency()->convert(
                        $handler->getBaseGrandTotal(),
                        'EUR'
                    );
                }
            }

            if ($amount < $requiredSize) {
                return false;
            }

            return true;
        } catch (Exception $exception) {
            return false;
        }
    }

    function getProductInstallmentByVendorCode(string $vendorCode)
    {
        $searchCriteriaBuilder = $this->searchCriteriaBuilder;
        $searchCriteria = $searchCriteriaBuilder->addFilter(
            'group_id',
            $vendorCode,
            'eq'
        )->create();

        $result = $this->installmentProductRepository->getList($searchCriteria)->getItems();

        if (empty($result)) {
            return null;
        }

        return $result;
    }
}
