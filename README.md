# Infrangible Price Discount Hyvä

Shows how much customers save next to reduced prices in stores with a Hyvä theme, like
`infrangible/m2-catalog-product-price-discount` does with Luma.

## How it works

- The savings appear below the price on the product page and in product lists.
- They follow the price after a variant, a custom option or a quantity with a tier price was selected, also in lists
  with swatches.
- The script is a file without inline code, so the module also works with the CSP version of the theme.
- The styles are plain CSS for Tailwind CSS 3 (Hyvä 1.3) and 4 (Hyvä 1.4 and newer).

## Configuration

The module has no settings of its own, it uses the ones of `infrangible/m2-catalog-product-price-discount`.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer
- Hyvä Theme 1.3.11 or newer
- `infrangible/m2-catalog-product-price-discount` 1.0

## Installation

```bash
composer require infrangible/m2-catalog-product-price-discount-hyva
bin/magento module:enable Infrangible_CatalogProductPriceDiscountHyva
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile` and `bin/magento setup:static-content:deploy`.

Generate the styles of the Hyvä theme again afterwards (`bin/magento hyva:config:generate`, then `npm run build` in the
folder `web/tailwind` of the theme).

## License

Infrangible Price Discount Hyvä is licensed under the MIT License - see the LICENSE file for details.
