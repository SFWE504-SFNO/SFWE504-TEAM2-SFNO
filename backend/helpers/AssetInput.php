<?php

/*
| Validates asset fields for create and update.
| Returns the cleaned fields, or stops with 400.
*/
class AssetInput
{
    public static function clean(array $data, PDO $conn, bool $creating, ?int $assetId = null): array
    {
        $asset = new Asset($conn);
        $clean = $asset->only($data);

        if ($creating) {
            Request::requireFields($clean, ['category_id', 'name', 'identifier']);
        }

        if (array_key_exists('category_id', $clean)) {
            $clean['category_id'] = Request::id($clean, 'category_id');

            if (!(new AssetCategory($conn))->exists($clean['category_id'])) {
                Response::error('category_id does not exist', 400);
            }
        }

        foreach (['name' => 150, 'identifier' => 100, 'location' => 255] as $field => $max) {
            if (array_key_exists($field, $clean) && $clean[$field] !== null) {
                $clean[$field] = trim((string) $clean[$field]);

                if ($clean[$field] === '' || strlen($clean[$field]) > $max) {
                    Response::error("{$field} must be 1-{$max} characters", 400);
                }
            }
        }

        if (isset($clean['identifier'])) {
            $existing = $asset->findByIdentifier($clean['identifier']);

            if ($existing && (int) $existing['asset_id'] !== $assetId) {
                Response::error('Another asset already uses this identifier', 409);
            }
        }

        if (isset($clean['status'])) {
            if (!Validator::inList($clean['status'], ASSET_STATUSES)) {
                Response::error('status must be one of: ' . implode(', ', ASSET_STATUSES), 400);
            }
            $clean['status'] = strtoupper($clean['status']);
        }

        if (isset($clean['source_type'])) {
            if (!Validator::inList($clean['source_type'], SOURCE_TYPES)) {
                Response::error('source_type must be one of: ' . implode(', ', SOURCE_TYPES), 400);
            }
            $clean['source_type'] = strtoupper($clean['source_type']);
        }

        if (!empty($clean['ip_address']) && filter_var($clean['ip_address'], FILTER_VALIDATE_IP) === false) {
            Response::error('ip_address is not a valid IP address', 400);
        }

        return $clean;
    }
}
