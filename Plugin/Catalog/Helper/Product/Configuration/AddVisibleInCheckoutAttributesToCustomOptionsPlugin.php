<?php
/**
 * Copyright © 2016 FireGento e.V.
 * See LICENSE.md bundled with this module for license details.
 */

namespace FireGento\MageSetup\Plugin\Catalog\Helper\Product\Configuration;

use FireGento\MageSetup\Service\GetVisibleCheckoutAttributesServiceInterface;
use Magento\Catalog\Helper\Product\Configuration;
use Magento\Catalog\Model\Product\Configuration\Item\ItemInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Quote\Model\Quote\Item;

/**
 * Plugin to add visible in checkout attributes to the custom option list.
 */
class AddVisibleInCheckoutAttributesToCustomOptionsPlugin
{
    /**
     * @var GetVisibleCheckoutAttributesServiceInterface
     */
    private $getVisibleCheckoutAttributesService;

    /**
     * @var Json
     */
    private Json $json;

    /**
     * AroundGetCustomOptionsPlugin constructor.
     *
     * @param GetVisibleCheckoutAttributesServiceInterface $getVisibleCheckoutAttributesService
     */
    public function __construct(
        GetVisibleCheckoutAttributesServiceInterface $getVisibleCheckoutAttributesService,
        Json $json
    )
    {
        $this->getVisibleCheckoutAttributesService = $getVisibleCheckoutAttributesService;
        $this->json = $json;
    }

    /**
     * Adds visible in checkout attribute to the custom options.
     *
     * @param Configuration $configuration
     * @param array $customOptions
     * @param ItemInterface $item
     *
     * @return array
     */
    public function afterGetCustomOptions(Configuration $configuration, array $customOptions, ItemInterface $item)
    {
        $attributes = $this->getVisibleCheckoutAttributesService->execute();

        $configurableAttributes = $item->getOptionByCode('attributes') ? $item->getOptionByCode('attributes')->getValue() : [];
        $configurableAttributes = is_string($configurableAttributes) ? array_keys($this->json->unserialize($configurableAttributes) ?: []) : [];

        foreach ($attributes as $attributeCode => $attribute) {
            if ($attributeCode === 'sku') {
                $value = $item->getProduct()->getSku();
            } else {
                $value = $attribute->getFrontend()->getValue($item->getProduct());
            }

            if ($item->getProduct()->getTypeId() == 'configurable') {
                // if the product is a configurable product, the attributes of the selected simple-product should be
                // returned instead of the products of the main-product
                if (in_array($attribute->getId(), $configurableAttributes)) {
                    // skip configurable attributes to prevent double output
                    continue;
                }

                if ($item instanceof Item
                    && isset($item->getChildren()[0])
                    && ($childItem = $item->getChildren()[0]) instanceof Item
                ) {
                    // use attribute value of selected simple-product
                    $value = $attribute->getFrontend()->getValue($childItem->getProduct());
                }
            }

            if (!$value) {
                continue;
            }

            $customOptions[] = [
                'label'       => $attribute->getStoreLabel(),
                'value'       => $value,
                'print_value' => $value
            ];
        }

        return $customOptions;
    }
}
