<?php
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/header.php");
$APPLICATION->SetTitle("Каталог");

use Bitrix\Main\Loader;

Loader::includeModule('iblock');
Loader::includeModule('catalog');
Loader::includeModule('currency');

$iblockId = 4;
global $USER;
?>
<main class="main">
    <div class="container">
        <h1 class="title h1"><?php $APPLICATION->ShowTitle(); ?></h1>

        <div class="catalog grid-12">
            <div class="catalog__filter">
                <div class="catalog__filter__inner">
                    <div class="catalog__filter__title p1">Фильтр</div>
                    <button class="catalog__filter__clear disable">
                        <span class="p1">очистить фильтр</span>
                        <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M1 0.890869L11.569 11.4621" stroke="#9EB1FC"/>
                            <path d="M11.5742 0.537354L1.00258 11.1089" stroke="#9EB1FC"/>
                        </svg>
                    </button>
                </div>

                <div class="catalog__filter__list">
                    <?php
                    $filterProperties = ["led_type", "number_of_diodes", "board_color", "supply_voltage", "degree_of_protection"];

                    foreach ($filterProperties as $code):
                        $prop = CIBlockProperty::GetList([], ["IBLOCK_ID" => $iblockId, "CODE" => $code])->GetNext();
                        if (!$prop) continue;
                        ?>
                        <div class="catalog__filter__category">
                            <div class="catalog__filter__category__title">
                                <div class="p1"><?= htmlspecialchars($prop["NAME"]) ?></div>
                                <svg width="23" height="14" viewBox="0 0 23 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M1 1.50006L11 12.5001L22 1.50006" stroke="#3F64FB" stroke-width="1.5"/>
                                </svg>
                            </div>
                            <div class="catalog__filter__category__list">
                                <?php
                                $propertyEnums = CIBlockPropertyEnum::GetList(
                                    ["SORT"=>"ASC", "VALUE"=>"ASC"],
                                    ["IBLOCK_ID" => $iblockId, "CODE" => $code]
                                );
                                while ($enum = $propertyEnums->GetNext()): ?>
                                    <button class="catalog__filter__category__item" data-code="<?= $code ?>" data-value="<?= (int)$enum['ID'] ?>">
                    <span class="catalog__filter__category__item__icon">
                      <svg width="8" height="7" viewBox="0 0 8 7" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M1 3L3.5 5.5L7 0.5" stroke="#F4F2E6"/>
                      </svg>
                    </span>
                                        <span class="p1"><?= htmlspecialchars($enum['VALUE']) ?></span>
                                    </button>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="catalog__product">
                <?php
                $res = CIBlockElement::GetList(
                    ["SORT"=>"ASC"],
                    ["IBLOCK_ID"=>$iblockId, "ACTIVE"=>"Y"],
                    false,
                    ["nPageSize"=>-1],
                    ["ID","NAME","DETAIL_PAGE_URL","PREVIEW_PICTURE","PROPERTY_*"]
                );

                // есть ли у этого каталога инфоблок офферов?
                $skuInfo = \CCatalogSKU::GetInfoByProductIBlock($iblockId);

                while ($item = $res->GetNextElement()):
                    $fields = $item->GetFields();
                    $props  = $item->GetProperties();

                    // покупаемый ID (если офферов нет — это сам товар)
                    $buyId = (int)$fields['ID'];
                    if (is_array($skuInfo) && !empty($skuInfo['IBLOCK_ID'])) {
                        $offers = \CCatalogSKU::getOffersList([$fields['ID']], 0, ['ACTIVE'=>'Y'], ['ID']);
                        if (!empty($offers[$fields['ID']])) {
                            $firstOffer = reset($offers[$fields['ID']]);
                            $buyId = (int)$firstOffer['ID'];
                        }
                    }

                    // цена по покупаемому ID
                    $priceBaseRaw = $priceActualRaw = null;
                    $groups = is_object($USER) ? $USER->GetUserGroupArray() : [2];
                    $optimal = \CCatalogProduct::GetOptimalPrice($buyId, 1, $groups, 'N');
                    if ($optimal && isset($optimal['RESULT_PRICE'])) {
                        $priceBaseRaw    = (float)$optimal['RESULT_PRICE']['BASE_PRICE'];
                        $priceActualRaw  = (float)$optimal['RESULT_PRICE']['DISCOUNT_PRICE'];
                    }

                    // галерея безопасно
                    $galleryIds = (array)($props['gallery']['VALUE'] ?? []);
                    if (empty($galleryIds) && !empty($fields['PREVIEW_PICTURE'])) {
                        $galleryIds = [$fields['PREVIEW_PICTURE']];
                    }

                    // артикул сFallback
                    $article = $props['ARTICLE']['VALUE'] ?? $props['article']['VALUE'] ?? '';
                    ?>
                    <div class="product-item">
                        <div class="product-item__gallery">
                            <div class="swiper product-preview">
                                <div class="swiper-wrapper">
                                    <?php
                                    $hasSlides = false;

                                    // Галерея из множественного свойства
                                    if (!empty($galleryIds)) {
                                        foreach ($galleryIds as $imgId) {
                                            $imgId = (int)$imgId;
                                            if ($imgId <= 0) { continue; }
                                            $imgSrc = CFile::GetPath($imgId);
                                            if (!$imgSrc) { continue; }
                                            $hasSlides = true;
                                            ?>
                                            <div class="swiper-slide">
                                                <img src="<?=$imgSrc?>" alt="<?=htmlspecialcharsbx($fields['NAME'])?>" class="product-item__gallery__image">
                                            </div>
                                            <?php
                                        }
                                    }

                                    if (!$hasSlides && !empty($fields['PREVIEW_PICTURE'])) {
                                        $fallback = CFile::GetPath($fields['PREVIEW_PICTURE']);
                                        if ($fallback) {
                                            ?>
                                            <div class="swiper-slide">
                                                <img src="<?=$fallback?>" alt="<?=htmlspecialcharsbx($fields['NAME'])?>" class="product-item__gallery__image">
                                            </div>
                                            <?php
                                        }
                                    }
                                    ?>
                                </div>
                                <div class="swiper-pagination"></div>
                            </div>
                        </div>
                        <div class="product-item__content">
                            <div class="product-item__content__inner">
                                <a href="<?=htmlspecialcharsbx($fields['DETAIL_PAGE_URL'])?>" class="product-item__content__title h4">
                                    <?=htmlspecialcharsbx($fields['NAME'])?>
                                </a>
                                <div class="product-item__content__article p1">
                                    Артикул:
                                    <?=htmlspecialcharsbx($props['article']['VALUE'] ?? '')?>
                                </div>
                            </div>
                            <div class="product-item__content__price">
                                <div class="product-item__content__price__inner">
                                    <?php if ($priceBaseRaw !== null && $priceActualRaw !== null): ?>
                                        <?php if ($priceBaseRaw == $priceActualRaw): ?>
                                            <div class="product-item__content__price__actual h4">
                                                <?= $priceActualRaw; ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="product-item__content__price__last h4">
                                                <?= $priceBaseRaw; ?>
                                            </div>
                                            <div class="product-item__content__price__actual h4">
                                                <?= $priceActualRaw; ?> руб./м
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                                <div class="product-item__content__price__action" data-product-id="<?= (int)$buyId ?>">
                                    <button class="product-item__content__price__add" type="button" aria-label="Добавить в корзину">
                                        <svg width="20" height="21" viewBox="0 0 20 21" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M11.7615 16.5084H5.24204C3.8242 16.5084 2.38859 15.3276 1.97359 13.8201L0.111242 7.05449C-0.102481 6.2778 -0.00539881 5.5019 0.377953 4.92571C0.761304 4.34952 1.39999 4.01891 2.13006 4.01891H15.9232L16.1956 2.76094C16.4858 1.4223 17.3357 -0.000183105 18.34 -0.000183105H19.4666C19.7614 -0.000183105 20 0.265173 20 0.593012C20 0.920852 19.7614 1.18621 19.4666 1.18621H18.3404C18.0914 1.18621 17.4819 1.88934 17.2333 3.03895L14.914 13.7481C14.584 15.2699 13.1697 16.5084 11.7615 16.5084ZM2.13042 5.20491C1.7364 5.20491 1.41883 5.35598 1.23569 5.63082C1.05291 5.90567 1.01592 6.28769 1.1315 6.70688L2.99385 13.4725C3.2698 14.475 4.2993 15.3217 5.24204 15.3217H11.7615C12.6904 15.3217 13.6587 14.4734 13.8763 13.4689L15.6665 5.20451L2.13042 5.20491Z" fill="#3F64FB"/>
                                            <path d="M4.60648 20.9997C3.58373 20.9997 2.75195 20.0748 2.75195 18.9374C2.75195 17.8 3.58373 16.8751 4.60648 16.8751C5.62922 16.8751 6.461 17.8 6.461 18.9374C6.461 20.0748 5.62922 20.9997 4.60648 20.9997ZM4.60648 18.0611C4.17192 18.0611 3.81879 18.4541 3.81879 18.937C3.81879 19.4199 4.17227 19.813 4.60648 19.813C5.04068 19.813 5.39416 19.4199 5.39416 18.937C5.39416 18.4541 5.04104 18.0611 4.60648 18.0611Z" fill="#3F64FB"/>
                                            <path d="M12.4327 20.9997C11.4099 20.9997 10.5781 20.0748 10.5781 18.9374C10.5781 17.8 11.4099 16.8751 12.4327 16.8751C13.4554 16.8751 14.2872 17.8 14.2872 18.9374C14.2872 20.0748 13.4554 20.9997 12.4327 20.9997ZM12.4327 18.0611C11.9981 18.0611 11.645 18.4541 11.645 18.937C11.645 19.4199 11.9984 19.813 12.4327 19.813C12.8669 19.813 13.2203 19.4199 13.2203 18.937C13.2203 18.4541 12.8672 18.0611 12.4327 18.0611Z" fill="#3F64FB"/>
                                        </svg>
                                    </button>
                                    <div class="product-item__content__price__counter">
                                        <button class="product-item__content__price__counter__minus" type="button" aria-label="Минус">
                                            <svg width="12" height="2" viewBox="0 0 12 2" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M11.832 1.74268H0V0.257324H11.832V1.74268Z" fill="#3F64FB"/>
                                            </svg>
                                        </button>
                                        <div class="product-item__content__price__counter__value">1</div>
                                        <button class="product-item__content__price__counter__plus" type="button" aria-label="Плюс">
                                            <svg width="13" height="12" viewBox="0 0 13 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path d="M12.6641 6.74268H7.48438V11.9097H6.01172V6.74268H0.832031V5.25732H6.01172V0.090332H7.48438V5.25732H12.6641V6.74268Z" fill="#3F64FB"/>
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="product-item__add">
                            <div class="product-item__add__now p1">
                                <a href="/check-out/" class="product-item__add__now__inner">
                                    Купить сейчас
                                    <svg width="13" height="14" viewBox="0 0 13 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M12.5809 7.58095C12.9018 7.2601 12.9018 6.7399 12.5809 6.41905L7.35242 1.19053C7.03157 0.869677 6.51137 0.869677 6.19053 1.19053C5.86968 1.51137 5.86968 2.03157 6.19052 2.35242L10.8381 7L6.19052 11.6476C5.86968 11.9684 5.86968 12.4886 6.19052 12.8095C6.51137 13.1303 7.03157 13.1303 7.35242 12.8095L12.5809 7.58095ZM0 7L-7.18252e-08 7.82158L12 7.82158L12 7L12 6.17842L7.18252e-08 6.17842L0 7Z" fill="#3F64FB"/>
                                    </svg>
                                </a>
                            </div>
                            <div class="product-item__add__cart">
                                <a href="/cart/" class="product-item__add__cart__inner p1">
                                    в корзину
                                    <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M11.832 6.74268H6.65234V11.9097H5.17969V6.74268H0V5.25732H5.17969V0.090332H6.65234V5.25732H11.832V6.74268Z" fill="#F4F2E6"/>
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
</main>
<?php require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/footer.php"); ?>
