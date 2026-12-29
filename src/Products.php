<?php

declare(strict_types=1);

namespace App;

use PDO;

final class Products
{
    // Only these values can enter ORDER BY, so the user cannot inject SQL there.
    private const SORTS = [
        'newest' => 'p.id DESC',
        'price_low' => 'p.price_paise ASC, p.id ASC',
        'price_high' => 'p.price_paise DESC, p.id ASC',
    ];

    public function __construct(private PDO $db)
    {
    }

    public function search(string $text = '', string $category = '', string $sort = 'newest'): array
    {
        $order = self::SORTS[$sort] ?? self::SORTS['newest'];

        // One query gets the products and their total stock (no N+1 problem).
        $query = $this->db->prepare(
            "SELECT p.*, SUM(v.stock) AS stock, MIN(v.id) AS first_variant,
                    (SELECT hex FROM variants WHERE product_id = p.id ORDER BY id LIMIT 1) AS hex
             FROM products p
             JOIN variants v ON v.product_id = p.id
             WHERE (? = '' OR p.category = ?) AND p.name LIKE ?
             GROUP BY p.id
             ORDER BY $order"
        );
        $query->execute([$category, $category, '%' . addcslashes($text, '%_\\') . '%']);

        return $query->fetchAll();
    }

    public function categories(): array
    {
        return $this->db->query('SELECT DISTINCT category FROM products ORDER BY category')
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    public function findBySlug(string $slug): ?array
    {
        $query = $this->db->prepare('SELECT * FROM products WHERE slug = ?');
        $query->execute([$slug]);
        $product = $query->fetch();

        if (!$product) {
            return null;
        }

        $query = $this->db->prepare('SELECT * FROM variants WHERE product_id = ? ORDER BY id');
        $query->execute([$product['id']]);
        $product['variants'] = $query->fetchAll();

        return $product;
    }

    /** Returns the variants with these ids, using the variant id as the key. */
    public function variants(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $marks = implode(',', array_fill(0, count($ids), '?'));
        $query = $this->db->prepare(
            "SELECT v.id, v.colour, v.hex, v.stock, p.name, p.slug, p.category, p.price_paise
             FROM variants v
             JOIN products p ON p.id = v.product_id
             WHERE v.id IN ($marks)"
        );
        $query->execute(array_values($ids));

        return array_column($query->fetchAll(), null, 'id');
    }
}
