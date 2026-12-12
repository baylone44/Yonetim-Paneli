<?php
/**
 * NPC item icon resolver (CI4 helper)
 * Usage: helper('npci'); npc_item_icon_url(123);
 * Same rules as Baslangic ItemIconUrl / Esya list: item_icon.icon under assets/img/icon/
 */
if (!function_exists('npc_item_icon_url')) {
    function npc_item_icon_url($item_vnum)
    {
        $item_vnum = (int) $item_vnum;
        if ($item_vnum <= 0) {
            return '';
        }

        $url = '';
        try {
            $icon = '';
            try {
                $dbPanel = \Config\Database::connect();
                $row = $dbPanel->table('item_icon')->where('vnum', $item_vnum)->get()->getRow();
                if ($row && !empty($row->icon)) {
                    $icon = str_replace('\\', '/', ltrim(trim((string) $row->icon), '/'));
                    // strip leading "icon/" if present (item_list style)
                    if (stripos($icon, 'icon/') === 0) {
                        $icon = substr($icon, 5);
                    }
                    // .tga -> .png
                    if (preg_match('/\.tga$/i', $icon)) {
                        $icon = preg_replace('/\.tga$/i', '.png', $icon);
                    }
                }
            } catch (\Throwable $e) {
            }

            $candidates = [];
            if ($icon !== '' && $icon !== '-' && $icon !== '.png') {
                $candidates[] = $icon;
                $base = basename($icon);
                if ($base !== '' && $base !== $icon) {
                    $candidates[] = $base;
                }
            }
            // Common Metin2 panel layouts when DB row missing
            $candidates[] = sprintf('item/%05d.png', $item_vnum);
            $candidates[] = 'item/' . $item_vnum . '.png';
            $candidates[] = $item_vnum . '.png';
            $candidates[] = sprintf('%05d.png', $item_vnum);
            $candidates[] = sprintf('%05d_1.png', $item_vnum);
            $candidates[] = sprintf('item/%05d_1.png', $item_vnum);

            $root = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'icon' . DIRECTORY_SEPARATOR;
            foreach (array_unique($candidates) as $cand) {
                $cand = str_replace(['../', '..\\'], '', (string) $cand);
                $full = $root . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $cand);
                if (is_file($full)) {
                    $url = base_url('assets/img/icon/' . str_replace('\\', '/', $cand));
                    break;
                }
            }

            // Esya style: still return DB path so browser can load / onerror hide
            if ($url === '' && $icon !== '' && $icon !== '-') {
                $url = base_url('assets/img/icon/' . str_replace('\\', '/', $icon));
            }
        } catch (\Throwable $e) {
        }

        return $url;
    }
}
