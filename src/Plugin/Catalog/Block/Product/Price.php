<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductPriceDiscountHyva\Plugin\Catalog\Block\Product;

use Hyva\Theme\Service\CurrentTheme;
use Hyva\Theme\ViewModel\ProductPrice;
use Infrangible\CatalogProductPriceDiscount\Helper\Data;
use Infrangible\CatalogProductPriceDiscount\Model\Renderer;
use Magento\Catalog\Block\Product\Price as Subject;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Pricing\Price\FinalPrice;
use Magento\Catalog\Pricing\Price\RegularPrice;
use Magento\ConfigurableProduct\Model\Product\Type\Configurable;

/**
 * Adds the discount after the price of the product page, which Hyvä renders without the price box of Magento.
 */
class Price
{
    /** The block with the price of the product page. */
    private const BLOCK_NAME = 'product.info.price';

    /**
     * @param CurrentTheme $currentTheme
     * @param ProductPrice $productPrice
     * @param Data $helper
     * @param Renderer $renderer
     */
    public function __construct(
        protected CurrentTheme $currentTheme,
        protected ProductPrice $productPrice,
        protected Data $helper,
        protected Renderer $renderer
    ) {
    }

    /**
     * Adds the discount with the data of the product that the script needs.
     *
     * @param Subject $subject
     * @param string $result
     *
     * @return string
     */
    public function afterToHtml(Subject $subject, string $result): string
    {
        // Hyvä uses the price box of Magento for hidden prices (minimum advertised price)
        if ($subject->getNameInLayout() !== self::BLOCK_NAME || trim($result) === '' ||
            str_contains($result, 'data-role="priceBox"') || ! $this->currentTheme->isHyva()) {
            return $result;
        }

        $product = $subject->getProduct();
        $storeId = $product->getStoreId();

        if ($product->getTypeId() === 'grouped' || ! $this->helper->isShownAt(Data::PLACE_PRODUCT_PAGE, $storeId)) {
            return $result;
        }

        return $result . $this->getDiscountHtml($product, $storeId);
    }

    /**
     * Returns the discount of a product.
     *
     * @param Product $product
     * @param int $storeId
     *
     * @return string an empty text if it can never have one
     */
    private function getDiscountHtml(Product $product, int $storeId): string
    {
        $regularPrice = $this->productPrice->getPriceValue(RegularPrice::PRICE_CODE, $product);
        $finalPrice = $this->productPrice->getPriceValue(FinalPrice::PRICE_CODE, $product);
        $text = $this->renderer->getText($regularPrice, $finalPrice, $storeId);

        // variants can have a discount if the first price has none
        if ($text === '' && $product->getTypeId() !== Configurable::TYPE_CODE) {
            return '';
        }

        return sprintf(
            '<div data-price-discount-product="%d" data-regular-price="%s" data-final-price="%s" ' .
            'data-regular-price-key="%s">%s</div>',
            (int)$product->getId(),
            $regularPrice,
            $finalPrice,
            $this->productPrice->displayPriceIncludingTax() ? 'oldPrice' : 'baseOldPrice',
            $this->renderer->renderUpdated($text, $storeId)
        );
    }
}
