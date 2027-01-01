<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductPriceDiscountHyva\Test\Unit\Plugin\Catalog\Block\Product;

use Hyva\Theme\Service\CurrentTheme;
use Hyva\Theme\ViewModel\ProductPrice;
use Infrangible\CatalogProductPriceDiscount\Helper\Data;
use Infrangible\CatalogProductPriceDiscount\Model\Renderer;
use Infrangible\CatalogProductPriceDiscountHyva\Plugin\Catalog\Block\Product\Price;
use Magento\Catalog\Block\Product\Price as Subject;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Pricing\Price\RegularPrice;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests the discount after the price of the product page.
 */
class PriceTest extends TestCase
{
    /**
     * The discount follows the price with the data for the script.
     *
     * @return void
     */
    public function testAddsDiscount(): void
    {
        $this->assertSame(
            'PRICE<div data-price-discount-product="7" data-regular-price="50" data-final-price="40" ' .
            'data-regular-price-key="oldPrice">[You save 10]</div>',
            $this->render('simple', 'You save 10')
        );
    }

    /**
     * Variants can have a discount, even if the first price has none.
     *
     * @return void
     */
    public function testAddsEmptyElementForVariants(): void
    {
        $this->assertStringContainsString('[]', $this->render('configurable', ''));
    }

    /**
     * Cases without a discount.
     *
     * @return array
     * @phpstan-return array<string, array{string, string, string, string, bool, bool}>
     */
    public static function getCasesWithoutDiscount(): array
    {
        return [
            'no discount'   => ['simple', '', 'product.info.price', 'PRICE', true, true],
            'grouped'       => ['grouped', 'Text', 'product.info.price', 'PRICE', true, true],
            'other block'   => ['simple', 'Text', 'other', 'PRICE', true, true],
            'hidden price'  => ['simple', 'Text', 'product.info.price', '<div data-role="priceBox">', true, true],
            'other theme'   => ['simple', 'Text', 'product.info.price', 'PRICE', false, true],
            'not enabled'   => ['simple', 'Text', 'product.info.price', 'PRICE', true, false],
            'empty product' => ['simple', 'Text', 'product.info.price', '', true, true]
        ];
    }

    /**
     * The price stays the same.
     *
     * @param string $type
     * @param string $text
     * @param string $blockName
     * @param string $html
     * @param bool $isHyva
     * @param bool $isShown
     *
     * @return void
     *
     * @dataProvider getCasesWithoutDiscount
     */
    #[DataProvider('getCasesWithoutDiscount')]
    public function testKeepsPrice(
        string $type,
        string $text,
        string $blockName,
        string $html,
        bool $isHyva,
        bool $isShown
    ): void {
        $this->assertSame($html, $this->render($type, $text, $blockName, $html, $isHyva, $isShown));
    }

    /**
     * Renders the price of a product for 40 instead of 50.
     *
     * @param string $type
     * @param string $text
     * @param string $blockName
     * @param string $html
     * @param bool $isHyva
     * @param bool $isShown
     *
     * @return string
     */
    private function render(
        string $type,
        string $text,
        string $blockName = 'product.info.price',
        string $html = 'PRICE',
        bool $isHyva = true,
        bool $isShown = true
    ): string {
        $product = $this->createStub(Product::class);
        $product->method('getId')->willReturn('7');
        $product->method('getTypeId')->willReturn($type);
        $product->method('getStoreId')->willReturn(1);

        $subject = $this->createStub(Subject::class);
        $subject->method('getNameInLayout')->willReturn($blockName);
        $subject->method('getProduct')->willReturn($product);

        $currentTheme = $this->createStub(CurrentTheme::class);
        $currentTheme->method('isHyva')->willReturn($isHyva);

        $productPrice = $this->createStub(ProductPrice::class);
        $productPrice->method('displayPriceIncludingTax')->willReturn(true);
        $productPrice->method('getPriceValue')->willReturnCallback(
            static fn (string $code): float => $code === RegularPrice::PRICE_CODE ? 50.0 : 40.0
        );

        $helper = $this->createStub(Data::class);
        $helper->method('isShownAt')->willReturn($isShown);

        $renderer = $this->createStub(Renderer::class);
        $renderer->method('getText')->willReturn($text);
        $renderer->method('renderUpdated')->willReturnCallback(static fn (string $text): string => '[' . $text . ']');

        return (new Price($currentTheme, $productPrice, $helper, $renderer))->afterToHtml($subject, $html);
    }
}
