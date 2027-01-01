/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */
/**
 * Updates the discount when Hyvä shows other prices: after selecting a variant of a configurable product (also in
 * product lists), custom options or a quantity with a tier price.
 */
(function () {
    'use strict';

    /**
     * The settings of the discount, which the base module writes for the script of Luma.
     *
     * @typedef {Object} DiscountConfig
     * @property {Number} minimumAmount
     * @property {Number} minimumPercentage
     * @property {String} text with the placeholders %amount and %percentage
     * @property {String} textWithoutPercentage
     */

    const configKey = 'Infrangible_CatalogProductPriceDiscount/js/price-discount';

    /**
     * Returns the text of the discount, like the server for the first prices.
     *
     * @param {DiscountConfig} config
     * @param {Number} oldPrice
     * @param {Number} finalPrice
     * @returns {String}
     */
    function getText(config, oldPrice, finalPrice) {
        const amount = Math.round((oldPrice - finalPrice) * 100) / 100,
            percentage = oldPrice > 0 ? Math.round((1 - finalPrice / oldPrice) * 100) : 0;

        if (oldPrice <= 0 || amount <= 0 || amount < config.minimumAmount || percentage < config.minimumPercentage) {
            return '';
        }

        return (percentage > 0 ? config.text : config.textWithoutPercentage)
            .replace('%amount', function () {
                // eslint-disable-next-line infrangible/known-window-properties -- Hyvä writes it into its pages
                return window.hyva.formatPrice(amount);
            })
            .replace('%percentage', String(percentage));
    }

    /**
     * Follows the price of a product in a list.
     *
     * @param {HTMLElement} element
     * @param {DiscountConfig} config
     * @param {String} productId
     */
    function followListPrice(element, config, productId) {
        window.addEventListener('update-prices-' + productId, function (event) {
            element.textContent = getText(config, event.detail.oldPrice.amount, event.detail.finalPrice.amount);
        });
    }

    /**
     * Follows the price of the product page.
     *
     * @param {HTMLElement} element
     * @param {DiscountConfig} config
     * @param {DOMStringMap} product the data of the product
     */
    function followProductPrice(element, config, product) {
        const activeOptions = new Set();

        let oldPrice = Number(product.regularPrice),
            finalPrice = Number(product.finalPrice),
            optionPrices = {};

        /**
         * Shows the discount of the current prices. The selected options are part of both.
         */
        function update() {
            let options = 0;

            activeOptions.forEach(function (optionId) {
                options += Number(optionPrices[optionId]) || 0;
            });

            element.textContent = getText(config, oldPrice + options, finalPrice + options);
        }

        window.addEventListener('update-prices-' + product.priceDiscountProduct, function (event) {
            oldPrice = (event.detail[product.regularPriceKey] || event.detail.oldPrice).amount;
            update();
        });
        window.addEventListener('update-product-final-price', function (event) {
            finalPrice = Number(event.detail) || finalPrice;
            update();
        });
        window.addEventListener('update-custom-option-prices', function (event) {
            optionPrices = event.detail || {};
            update();
        });
        window.addEventListener('update-custom-option-active', function (event) {
            activeOptions[event.detail.active ? 'add' : 'delete'](event.detail.customOptionId);
            update();
        });
    }

    document.querySelectorAll('[data-role="price-discount"]').forEach(function (element) {
        const config = JSON.parse(element.dataset.mageInit)[configKey],
            product = element.closest('[data-price-discount-product]'),
            form = element.closest('form'),
            input = form ? form.querySelector('input[name="product"]') : null;

        if (product) {
            followProductPrice(element, config, product.dataset);
        } else if (input) {
            followListPrice(element, config, input.value);
        }
    });
}());
