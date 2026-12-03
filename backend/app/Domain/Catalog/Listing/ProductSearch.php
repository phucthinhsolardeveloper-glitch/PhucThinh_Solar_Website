<?php

namespace App\Domain\Catalog\Listing;

use App\Domain\Catalog\PricingPolicy;
use App\Support\SiteSettings;
use App\Support\Text;
use Illuminate\Support\Facades\DB;

/**
 * Product search: the raw keyword against
 * names, specs and content, its slug form against slugs, and a compact form (no separators) against
 * model codes, so "BCT-WR10" also finds "bctwr10".
 */
class ProductSearch
{
    private const RAW_FIELDS = ['p.name', 'p.code', 'p.pdp_profile', 'p.summary', 'p.highlights', 'p.applications', 'p.installation', 'p.body', 'p.additional_specs collate utf8mb4_unicode_ci',
        'p.specs_html', 'p.warranty', 'p.battery_capacity', 'p.panel_power', 'p.light_source', 'p.lamp_dimensions', 'p.color_temperature', 'p.light_color', 'p.material',
        'p.charging_time', 'p.lighting_time', 'p.waterproof_rating', 'p.led_chip', 'p.lighting_area', 'p.installation_height', 'p.panel_dimensions', 'p.package_contents',
        'p.carton_quantity', 'p.carton_dimensions', 'p.price_range'];

    // JSON columns compare byte-for-byte in MariaDB; the collate makes them case-insensitive like the other text columns.
    private const COMPACT_FIELDS = ['p.code', 'p.slug', 'p.pdp_profile', 'p.additional_specs collate utf8mb4_unicode_ci', 'p.specs_html', 'p.body', 'p.summary'];

    private const SYNONYM_FIELDS = ['p.name', 'p.summary', 'p.highlights', 'p.applications'];

    public function __construct(private readonly SiteSettings $settings, private readonly ProductCard $cards, private readonly SearchSynonyms $synonyms) {}

    /** @return array{0: int, 1: array<string, mixed>} */
    public function handle(array $get): array
    {
        $bad = [400, ['error' => ['code' => 'BAD_QUERY']]];
        if (array_diff(array_keys($get), ['keyword', 'page', 'per_page', 'brand', 'price', 'sort'])) {
            return $bad;
        }
        $keyword = isset($get['keyword']) && is_scalar($get['keyword']) ? trim((string) $get['keyword']) : '';
        $int = '/^[1-9][0-9]*$/';
        $valid = fn (string $key, string $pattern) => ! isset($get[$key]) || (is_string($get[$key]) && preg_match($pattern, $get[$key]));
        if ($keyword === '' || mb_strlen($keyword) > 100 || preg_match('/[\x00-\x1F\x7F]/', $keyword) || ! $valid('page', $int) || ! $valid('per_page', $int)
            || ! $valid('brand', '/^[1-9][0-9]*(?:,[1-9][0-9]*)*$/') || ! $valid('price', '/^[123](?:,[123])*$/')
            || (isset($get['sort']) && ! in_array($get['sort'], ['default', 'abc', 'abc-desc', 'price', 'price-desc', 'new', 'new-desc'], true))) {
            return $bad;
        }
        $page = (int) ($get['page'] ?? 1);
        $perPage = (int) ($get['per_page'] ?? 20);
        if ($page > 10000 || $perPage > 48) {
            return $bad;
        }
        $slugForm = Text::changeTitle(htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8'));
        if ($slugForm === '') {
            return $bad;
        }
        $sort = $get['sort'] ?? 'default';
        $pricesVisible = $this->settings->productPricesVisible();

        $clauses = [];
        $params = [];
        foreach (self::RAW_FIELDS as $field) {
            $clauses[] = $field.' LIKE ?';
            $params[] = '%'.$keyword.'%';
        }
        $clauses[] = 'p.slug LIKE ?';
        $params[] = '%'.$slugForm.'%';
        $clauses[] = 'exists (select 1 from brands b where b.id = p.brand_id and (b.name LIKE ? or b.slug LIKE ?))';
        array_push($params, '%'.$keyword.'%', '%'.$slugForm.'%');
        $compact = (string) preg_replace('/[^a-z0-9]/', '', strtolower($slugForm));
        if ($compact !== '') {
            foreach (self::COMPACT_FIELDS as $field) {
                $expr = 'LOWER('.$field.')';
                foreach (['-', ' ', '_', '/', '.'] as $separator) {
                    $expr = "REPLACE({$expr}, '{$separator}', '')";
                }
                $clauses[] = $expr.' LIKE ?';
                $params[] = '%'.$compact.'%';
            }
        }
        // Same thing under another name ("inverter" → "biến tần"): fewer columns, the ones a name would show in.
        foreach ($this->synonyms->variants($keyword) as [$raw, $slug]) {
            foreach (self::SYNONYM_FIELDS as $field) {
                $clauses[] = $field.' LIKE ?';
                $params[] = '%'.$raw.'%';
            }
            $clauses[] = 'p.slug LIKE ?';
            $params[] = '%'.$slug.'%';
        }
        $db = DB::connection();
        $match = '('.implode(' or ', $clauses).')';
        // The keyword alone picks phrase or word matching; brand and price filters only narrow that result.
        if (($terms = SearchTerms::where($keyword)) !== null
            && ! $db->selectOne("select 1 found from products p where {$match} and p.is_visible = 1 limit 1", $params)) {
            [$match, $params] = $terms;
        }
        $where = $match.' and p.is_visible = 1';
        $brandIds = isset($get['brand']) ? array_values(array_unique(array_map('intval', explode(',', $get['brand'])))) : [];
        $priceKeys = isset($get['price']) && $pricesVisible ? array_values(array_unique(explode(',', $get['price']))) : [];
        if ($brandIds) {
            $where .= ' and p.brand_id in ('.implode(',', array_fill(0, count($brandIds), '?')).')';
            array_push($params, ...$brandIds);
        }
        if ($priceKeys) {
            [$sql, $values] = CatalogFilters::price(implode(',', $priceKeys));
            $where .= $sql;
            array_push($params, ...$values);
        }
        $total = (int) ($db->selectOne("select count(*) total from products p where {$where}", $params)->total ?? 0);
        $order = CatalogFilters::sort($sort, $pricesVisible) ?? CatalogFilters::defaultOrder();
        $orderParams = [];
        if ($sort === 'default') {
            // The shop's starting order puts lamps first. A product that carries the typed words (or another name of the
            // same thing) in its own name comes before one that only mentions them in its text; a chosen sort is left alone.
            $named = [];
            foreach ([[$keyword, $slugForm], ...$this->synonyms->variants($keyword)] as [$raw, $slug]) {
                $named[] = '(p.name LIKE ? or p.slug LIKE ?)';
                array_push($orderParams, '%'.$raw.'%', '%'.$slug.'%');
            }
            $order = 'case when '.implode(' or ', $named).' then 0 else 1 end, '.$order;
        }
        $pricing = new PricingPolicy($pricesVisible);
        $products = [];
        foreach ($db->select('select '.CatalogFilters::CARD_BASE." from products p where {$where} order by {$order} limit ".(($page - 1) * $perPage).', '.$perPage, [...$params, ...$orderParams]) as $row) {
            if ($dto = $this->cards->dto((array) $row, $pricing)) {
                $products[] = $dto;
            }
        }
        $brands = [];
        foreach ($db->table('brands')->where('is_visible', true)->orderBy('sort_order')->orderByDesc('id')->get(['id', 'name']) as $row) {
            $name = Text::plain($row->name);
            if ((int) $row->id > 0 && $name !== '') {
                $brands[] = ['id' => (int) $row->id, 'name' => $name];
            }
        }

        return [200, [
            'schemaVersion' => 1,
            'locale' => 'vi',
            'keyword' => Text::plain($keyword),
            'products' => $products,
            'pagination' => ['page' => $page, 'perPage' => $perPage, 'total' => $total],
            'filters' => ['brands' => $brands, 'priceRanges' => $pricesVisible ? array_map(fn ($key, $range) => ['key' => (string) $key, 'label' => $range[2]], array_keys(CatalogFilters::PRICE_RANGES), CatalogFilters::PRICE_RANGES) : []],
            'selected' => ['brandIds' => $brandIds, 'priceKeys' => $priceKeys, 'sort' => $sort],
        ]];
    }
}
