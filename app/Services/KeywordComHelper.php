<?php

namespace App\Services;

class KeywordComHelper
{
    /**
     * Map of connected Keyword.com property_id => website site_name.
     *
     * @return array<string, string>
     */
    public static function getConnectedKeywordMap(): array
    {
        $rows = \App\Modules\CRM\Websites\Models\WebsiteIntegration::where('integration_type', 'keyword')
            ->whereNotNull('property_id')
            ->where('property_id', '!=', '')
            ->with('website:id,site_name')
            ->get(['website_id', 'property_id']);

        $map = [];
        foreach ($rows as $row) {
            $pid = (string) ($row->property_id ?? '');
            if ($pid !== '') {
                $map[$pid] = (string) ($row->website?->site_name ?? 'Website #' . $row->website_id);
            }
        }

        return $map;
    }

    /**
     * Expand Keyword.com groups/projects with their nested tags (sub-accounts) for dropdown selection.
     *
     * @param  array<int, array>  $projects
     * @param  array<string, string>  $connectedMap
     * @return array<int, array>
     */
    public static function extractProjectsWithTags(array $projects, array $connectedMap = []): array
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
                    'is_connected' => isset($connectedMap[$groupId]),
                    'connected_site' => $connectedMap[$groupId] ?? null,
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
                    'is_connected' => isset($connectedMap[$groupId]),
                    'connected_site' => $connectedMap[$groupId] ?? null,
                ];
            }

            if (!empty($activeTags)) {
                usort($activeTags, fn ($a, $b) => strcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? '')));

                foreach ($activeTags as $tag) {
                    $tagId = (string) $tag['id'];
                    $tagName = (string) ($tag['name'] ?? ('Tag ' . $tagId));
                    $tagKwCount = isset($tag['keywords_count']) ? (int) $tag['keywords_count'] : null;
                    $kwSuffix = $tagKwCount !== null ? ' (' . $tagKwCount . ')' : '';
                    $fullId = $groupId . '::tag::' . $tagId;

                    $options[] = [
                        'id' => $fullId,
                        'name' => $groupName . '[sub]' . $tagName . $kwSuffix,
                        'is_sub' => true,
                        'parent_name' => $groupName,
                        'sub_name' => $tagName,
                        'keywords_count' => $tagKwCount,
                        'has_subs' => false,
                        'is_connected' => isset($connectedMap[$fullId]),
                        'connected_site' => $connectedMap[$fullId] ?? null,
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
