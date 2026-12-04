<?php

namespace App\Services\Shop;

use App\Models\Shop\Variant;

/**
 * Расчёт цен с акциями — единственный источник правды (сайт только показывает результат).
 *
 * Акции:
 *  - комплекты (settings.bundles): набор товаров по 1 шт. → −percent% на каждую вещь набора;
 *  - PDF к печатной (settings.pdf_with_print_percent): PDF книги, если в заказе есть её печатная версия;
 *  - опт (settings.wholesale_tiers): от N штук одной позиции.
 * Скидки не суммируются: каждой единице товара достаётся лучшая из подходящих.
 * Позиция может разбиться на несколько строк (часть штук в комплекте, часть без) —
 * так у каждой строки целая цена за штуку и сумма в чеке Click/Payme сходится.
 */
class Pricing
{
    /**
     * @param array<int, array{variant_id:int, qty:int}> $lines
     * @return array{items: array<int, array>, subtotal:int, total:int, savings:int, offers: array<int, string>}
     */
    public static function quote(array $lines, string $locale = 'ru'): array
    {
        $lines = array_values(array_filter($lines, fn ($l) => ($l['qty'] ?? 0) > 0));
        if (! $lines) throw new ShopException('empty_cart');
        $variants = Variant::with('product')->whereIn('id', array_column($lines, 'variant_id'))->get()->keyBy('id');
        $s = ShopSettings::all();

        // склеиваем дубли одного варианта
        $merged = [];
        foreach ($lines as $l) {
            $v = $variants[$l['variant_id']] ?? null;
            if (! $v || ! $v->product->is_visible) throw new ShopException('variant_not_found');
            if (! $v->available()) throw new ShopException('out_of_stock');
            $merged[$v->id] = ($merged[$v->id] ?? 0) + (int) $l['qty'];
        }

        // единицы товара: [variant, percent, note, in_bundle]
        $units = [];
        foreach ($merged as $vid => $qty) {
            $v = $variants[$vid];
            $qty = $v->isDigital() ? 1 : max(1, min(100, $qty));
            for ($i = 0; $i < $qty; $i++) $units[] = ['v' => $v, 'percent' => 0, 'note' => null, 'bundle' => false];
        }
        $best = function (array &$u, int $percent, string $note) {
            if ($percent > $u['percent']) {
                $u['percent'] = $percent;
                $u['note'] = $note;
            }
        };
        $t = fn (array $l10n) => ($l10n[$locale] ?? '') ?: ($l10n['ru'] ?? '');
        $offers = [];

        // 1. Комплекты — сначала самые выгодные
        $bundles = array_filter($s['bundles'] ?? [], fn ($b) => ($b['active'] ?? true) && ! empty($b['items']));
        usort($bundles, fn ($a, $b) => ($b['percent'] ?? 0) <=> ($a['percent'] ?? 0));
        foreach ($bundles as $b) {
            while (true) {
                $picked = [];
                foreach ($b['items'] as $comp) {
                    $idx = null;
                    foreach ($units as $k => $u) {
                        if ($u['bundle'] || in_array($k, $picked, true)) continue;
                        if ($u['v']->product->slug !== $comp['slug']) continue;
                        if (! empty($comp['format']) && $u['v']->format !== $comp['format']) continue;
                        $idx = $k;
                        break;
                    }
                    if ($idx === null) break 2;
                    $picked[] = $idx;
                }
                $note = self::noteBundle($locale, $t($b['title']), (int) $b['percent']);
                foreach ($picked as $k) {
                    $units[$k]['bundle'] = true;
                    $best($units[$k], (int) $b['percent'], $note);
                }
                $offers[$b['id']] = $note;
            }
        }

        // 2. PDF к печатной
        $pdfPercent = (int) ($s['pdf_with_print_percent'] ?? 0);
        if ($pdfPercent > 0) {
            $printProducts = [];
            foreach ($units as $u) if ($u['v']->format === 'print') $printProducts[$u['v']->product_id] = true;
            foreach ($units as $k => $u) {
                if ($u['v']->isDigital() && isset($printProducts[$u['v']->product_id])) {
                    $best($units[$k], $pdfPercent, self::notePdf($locale, $pdfPercent));
                    $offers['pdf'] = self::notePdf($locale, $pdfPercent);
                }
            }
        }

        // 3. Опт — по количеству одной позиции
        $tiers = $s['wholesale_tiers'] ?? [];
        usort($tiers, fn ($a, $b) => $b['min'] <=> $a['min']);
        foreach ($merged as $vid => $qty) {
            if ($variants[$vid]->isDigital()) continue;
            foreach ($tiers as $tier) {
                if ($qty >= (int) $tier['min']) {
                    $note = self::noteWholesale($locale, (int) $tier['min'], (int) $tier['percent']);
                    foreach ($units as $k => $u) if ($u['v']->id === $vid) $best($units[$k], (int) $tier['percent'], $note);
                    $offers['wholesale'] = $note;
                    break;
                }
            }
        }

        // сборка строк: одна строка на (вариант, скидка)
        $groups = [];
        foreach ($units as $u) {
            $key = $u['v']->id.'|'.$u['percent'].'|'.$u['note'];
            $groups[$key] ??= ['v' => $u['v'], 'percent' => $u['percent'], 'note' => $u['note'], 'qty' => 0];
            $groups[$key]['qty']++;
        }
        $items = [];
        $subtotal = 0;
        $total = 0;
        foreach ($groups as $g) {
            $v = $g['v'];
            $price = self::discounted($v->price, $g['percent']);
            $subtotal += $v->price * $g['qty'];
            $total += $price * $g['qty'];
            $items[] = [
                'variant_id'     => $v->id,
                'product_id'     => $v->product_id,
                'title'          => $v->product->titleIn($locale),
                'variant_label'  => $v->labelIn($locale),
                'is_digital'     => $v->isDigital(),
                'price'          => $price,
                'price_original' => $g['percent'] ? $v->price : null,
                'discount_note'  => $g['note'],
                'qty'            => $g['qty'],
                'ikpu'           => $v->product->ikpu,
                'package_code'   => $v->product->package_code,
                'vat_percent'    => $v->product->vat_percent,
            ];
        }

        return ['items' => $items, 'subtotal' => $subtotal, 'total' => $total, 'savings' => $subtotal - $total, 'offers' => array_values($offers)];
    }

    /** Цена со скидкой, округлённая до 100 сум. */
    public static function discounted(int $price, int $percent): int
    {
        if ($percent <= 0) return $price;
        return (int) (round($price * (100 - $percent) / 100 / 100) * 100);
    }

    private static function noteBundle(string $l, string $title, int $p): string
    {
        return match ($l) {
            'uz' => "To'plam «{$title}» −{$p}%",
            'en' => "Bundle “{$title}” −{$p}%",
            default => "Комплект «{$title}» −{$p}%",
        };
    }

    private static function notePdf(string $l, int $p): string
    {
        return match ($l) {
            'uz' => "Bosma kitob bilan PDF −{$p}%",
            'en' => "PDF with the print edition −{$p}%",
            default => "PDF к печатной книге −{$p}%",
        };
    }

    private static function noteWholesale(string $l, int $min, int $p): string
    {
        return match ($l) {
            'uz' => "Ulgurji: {$min} donadan −{$p}%",
            'en' => "Bulk: {$min}+ pcs −{$p}%",
            default => "Опт от {$min} шт. −{$p}%",
        };
    }
}
