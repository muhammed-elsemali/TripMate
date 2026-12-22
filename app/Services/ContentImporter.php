<?php

namespace App\Services;

use App\Models\Guide;
use App\Models\Phrase;
use App\Models\Place;

/**
 * Loads places, phrases and guides from the data files in database/seeders/data/.
 *
 * Two modes:
 * - $overwrite = false (php artisan db:seed, migrate --seed): ONLY adds rows whose slug is missing.
 *   Places and phrases edited in the admin are never overwritten.
 * - $overwrite = true  (php artisan content:reset): every row in the files is written again,
 *   so admin edits to those rows are lost. Rows created in the admin (slugs not in the files)
 *   are kept unless $prune = true.
 *
 * Returns counts: ['created' => n, 'updated' => n, 'kept' => n, 'deleted' => n].
 */
class ContentImporter
{
    public function places(bool $overwrite = false, bool $prune = false): array
    {
        $rows = require database_path('seeders/data/places.php');
        $count = ['created' => 0, 'updated' => 0, 'kept' => 0, 'deleted' => 0];

        foreach ($rows as $data) {
            $row = collect($data)->except(['name', 'summary', 'description', 'tip'])->all();
            // name => ['ar' => ..., 'tr' => ..., 'en' => ...]  →  name_ar, name_tr, name_en
            foreach (['name', 'summary', 'description', 'tip'] as $field) {
                foreach (Place::LOCALES as $locale) {
                    $row["{$field}_{$locale}"] = $data[$field][$locale] ?? null;
                }
            }

            $this->write(Place::class, $data['slug'], $row, $overwrite, $count);
        }

        if ($prune) {
            $count['deleted'] = Place::whereNotIn('slug', array_column($rows, 'slug'))->delete();
        }

        return $count;
    }

    public function phrases(bool $overwrite = false, bool $prune = false): array
    {
        $data = require database_path('seeders/data/phrases.php');
        $count = ['created' => 0, 'updated' => 0, 'kept' => 0, 'deleted' => 0];
        $slugs = [];

        foreach ($data as $category => $rows) {
            foreach ($rows as $sort => [$slug, $tr, $ar, $en, $pronunciationAr, $pronunciationEn]) {
                $this->write(Phrase::class, $slug, [
                    'category' => $category,
                    'sort' => $sort,
                    'text_tr' => $tr,
                    'text_ar' => $ar,
                    'text_en' => $en,
                    'pronunciation_ar' => $pronunciationAr,
                    'pronunciation_en' => $pronunciationEn,
                ], $overwrite, $count);
                $slugs[] = $slug;
            }
        }

        if ($prune) {
            $count['deleted'] = Phrase::whereNotIn('slug', $slugs)->delete();
        }

        return $count;
    }

    /**
     * Guides with their items (database/seeders/data/guides.php). A guide and its items are one unit:
     * a missing slug is created with all items; with $overwrite the guide is rewritten and its items
     * are replaced; otherwise an existing guide (maybe edited in the admin) is left alone.
     */
    public function guides(bool $overwrite = false, bool $prune = false): array
    {
        $rows = require database_path('seeders/data/guides.php');
        $count = ['created' => 0, 'updated' => 0, 'kept' => 0, 'deleted' => 0];

        foreach ($rows as $data) {
            $attributes = ['audience' => $data['audience'], 'sort' => $data['sort']];
            foreach (Guide::LOCALES as $locale) {
                $attributes["title_{$locale}"] = $data['title'][$locale];
                $attributes["summary_{$locale}"] = $data['summary'][$locale];
            }

            $guide = Guide::where('slug', $data['slug'])->first();
            if ($guide && ! $overwrite) {
                $count['kept']++;

                continue;
            }
            if ($guide) {
                $guide->update($attributes);
                $guide->items()->delete();
                $count['updated']++;
            } else {
                $guide = Guide::create(['slug' => $data['slug']] + $attributes);
                $count['created']++;
            }

            foreach ($data['items'] as $position => $item) {
                $row = [
                    'position' => $position + 1,
                    'source_name' => $item['source_name'] ?? null,
                    'source_url' => $item['source_url'] ?? null,
                    'verified_at' => $item['verified_at'] ?? null,
                    'needs_check' => $item['needs_check'] ?? false,
                ];
                foreach (Guide::LOCALES as $locale) {
                    $row["heading_{$locale}"] = $item['heading'][$locale];
                    $row["body_{$locale}"] = $item['body'][$locale];
                }
                $guide->items()->create($row);
            }
        }

        if ($prune) {
            $count['deleted'] = Guide::whereNotIn('slug', array_column($rows, 'slug'))->delete();
        }

        return $count;
    }

    private function write(string $model, string $slug, array $attributes, bool $overwrite, array &$count): void
    {
        $existing = $model::where('slug', $slug)->first();

        if ($existing === null) {
            $model::create(['slug' => $slug] + $attributes);
            $count['created']++;
        } elseif ($overwrite) {
            $existing->update($attributes);
            $count['updated']++;
        } else {
            $count['kept']++;   // an admin may have edited it: leave it alone
        }
    }
}
