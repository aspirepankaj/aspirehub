<?php

namespace App\Services;

class KeywordComHelper
{
    /**
     * Expand Keyword.com groups/projects with their nested tags (sub-accounts) for dropdown selection.
     *
     * @param  array<int, array>  $projects
     * @return array<int, array{id: string, name: string}>
     */
    public static function extractProjectsWithTags(array $projects): array
    {
        $options = [];

        foreach ($projects as $p) {
            $groupId = (string) ($p['id'] ?? uniqid());
            $groupName = (string) ($p['attributes']['name'] ?? $groupId ?: 'Unknown Project');

            $options[] = [
                'id' => $groupId,
                'name' => $groupName,
            ];

            $tags = $p['attributes']['tags'] ?? [];
            if (!empty($tags) && is_array($tags)) {
                $activeTags = array_values(array_filter($tags, fn ($t) => is_array($t) && empty($t['deleted_at']) && isset($t['id'])));
                usort($activeTags, fn ($a, $b) => strcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? '')));

                foreach ($activeTags as $tag) {
                    $tagId = (string) $tag['id'];
                    $tagName = (string) ($tag['name'] ?? ('Tag ' . $tagId));
                    $kwCount = isset($tag['keywords_count']) ? ' (' . (int) $tag['keywords_count'] . ')' : '';

                    $options[] = [
                        'id' => $groupId . '::tag::' . $tagId,
                        'name' => $groupName . '[sub]' . $tagName . $kwCount,
                    ];
                }
            }
        }

        return $options;
    }

    /**
     * Split stored property_id into group_id and optional tag_id.
     *
     * @return array{group_id: string, tag_id: ?string}
     */
    public static function parsePropertyId(string $propertyId): array
    {
        if (str_contains($propertyId, '::tag::')) {
            [$groupId, $tagId] = explode('::tag::', $propertyId, 2);
            return [
                'group_id' => $groupId,
                'tag_id' => $tagId !== '' ? $tagId : null,
            ];
        }

        return [
            'group_id' => $propertyId,
            'tag_id' => null,
        ];
    }

    /**
     * Filter Keyword.com keyword items to those belonging to a specific tag ID.
     *
     * @param  array<int, array>  $items
     * @return array<int, array>
     */
    public static function filterItemsByTag(array $items, ?string $tagId): array
    {
        if ($tagId === null || $tagId === '') {
            return $items;
        }

        return array_values(array_filter($items, function ($item) use ($tagId) {
            $tags = $item['attributes']['tags'] ?? [];
            if (!is_array($tags)) {
                return false;
            }
            foreach ($tags as $t) {
                if ((string) ($t['id'] ?? '') === (string) $tagId) {
                    return true;
                }
            }
            return false;
        }));
    }
}
