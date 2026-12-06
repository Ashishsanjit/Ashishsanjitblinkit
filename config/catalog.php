<?php
declare(strict_types=1);

function loadProductCatalog(): array
{
    $html = file_get_contents(__DIR__ . '/../BLINKIT.html');
    if ($html === false ||
        preg_match_all(
            '/<button\b(?=[^>]*\bclass="[^"]*\badd-btn\b[^"]*")[^>]*>/i',
            $html,
            $buttonMatches
        ) === false ||
        count($buttonMatches[0]) === 0) {
        throw new RuntimeException('The product catalog could not be loaded.');
    }

    $catalog = [];
    foreach ($buttonMatches[0] as $button) {
        if (!preg_match('/\bdata-id="([^"]+)"/i', $button, $idMatch) ||
            !preg_match('/\bdata-name="([^"]+)"/i', $button, $nameMatch) ||
            !preg_match('/\bdata-price="([0-9]+(?:\.[0-9]{1,2})?)"/i', $button, $priceMatch)) {
            throw new RuntimeException('A product is missing its server catalog data.');
        }

        $id = html_entity_decode($idMatch[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $name = trim(html_entity_decode($nameMatch[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if (!preg_match('/^[a-z0-9][a-z0-9_-]{0,99}$/iD', $id) ||
            $name === '' || strlen($name) > 150 ||
            array_key_exists($id, $catalog)) {
            throw new RuntimeException('The product catalog contains invalid or duplicate data.');
        }

        $catalog[$id] = [
            'name' => $name,
            'price_cents' => (int) round((float) $priceMatch[1] * 100),
        ];
    }

    return $catalog;
}
