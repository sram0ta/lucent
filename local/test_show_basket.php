<?php
use Bitrix\Main\Loader;
use Bitrix\Sale\Basket;
use Bitrix\Sale\Fuser;

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

Loader::includeModule('sale');
Loader::includeModule('catalog');

$siteId  = SITE_ID;
$fuserId = Fuser::getId(); // уникальный идентификатор «покупателя» (привязан к сессии/пользователю)
$basket  = Basket::loadItemsForFUser($fuserId, $siteId);

echo "<pre>";
foreach ($basket as $basketItem) {
    echo "ID корзины: " . $basketItem->getId() . PHP_EOL;
    echo "ID товара: " . $basketItem->getProductId() . PHP_EOL;
    echo "Название: " . $basketItem->getField("NAME") . PHP_EOL;
    echo "Количество: " . $basketItem->getQuantity() . PHP_EOL;
    echo "Цена: " . $basketItem->getPrice() . PHP_EOL;
    echo "Сумма: " . $basketItem->getFinalPrice() . PHP_EOL;
    echo str_repeat("-", 30) . PHP_EOL;
}
echo "</pre>";
