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
            $groupKwCount = isset($p['attributes']['keywords_count']) ? (int) $p['attributes']['keywords_count'] : null;

            $tags = $p['attributes']['tags'] ?? [];
            $activeTags = (!empty($tags) && is_array($tags))
                ? array_values(array_filter($tags, fn ($t) => is_array($t) && empty($t['deleted_at']) && isset($t['id'])))
                : [];

            $isNamedSub = str_contains($groupName, '[sub]');
            if ($isNamedSub) {
                [$parentPart, $subPart] = explode('[sub]', $groupName, 2);
                $options[] = [
                    'id' => $groupId,
                    'name' => $groupName,
                    'is_sub' => true,
                    'parent_name' => trim($parentPart),
                    'sub_name' => trim($subPart),
                    'keywords_count' => $groupKwCount,
                    'has_subs' => false,
                ];
            } else {
                $options[] = [
                    'id' => $groupId,
                    'name' => $groupName,
                    'is_sub' => false,
                    'parent_name' => $groupName,
                    'sub_name' => null,
                    'keywords_count' => $groupKwCount,
                    'has_subs' => !empty($activeTags),
                ];
            }

            if (!empty($activeTags)) {
                usort($activeTags, fn ($a, $b) => strcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? '')));

                foreach ($activeTags as $tag) {
                    $tagId = (string) $tag['id'];
                    $tagName = (string) ($tag['name'] ?? ('Tag ' . $tagId));
                    $tagKwCount = isset($tag['keywords_count']) ? (int) $tag['keywords_count'] : null;
                    $kwSuffix = $tagKwCount !== null ? ' (' . $tagKwCount . ')' : '';

                    $options[] = [
                        'id' => $groupId . '::tag::' . $tagId,
                        'name' => $groupName . '[sub]' . $tagName . $kwSuffix,
                        'is_sub' => true,
                        'parent_name' => $groupName,
                        'sub_name' => $tagName,
                        'keywords_count' => $tagKwCount,
                        'has_subs' => false,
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
