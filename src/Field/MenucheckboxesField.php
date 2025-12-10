<?php

namespace Bionic\Plugin\Content\ImageSlider\Field;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\LanguageHelper;

class MenucheckboxesField extends FormField
{
    protected $type = 'Menucheckboxes';

    protected function getInput()
    {
        $html = [];
        $values = $this->getSelectedValues();
        $menuItems = $this->getMenuItems();
        $languages = $this->getLanguages();
        
        $html[] = '<div style="max-height:350px;overflow-y:auto;border:1px solid #555;border-radius:4px;padding:10px;background:#2a2a2a;">';

        $currentMenutype = '';
        $currentLang = '';
        
        foreach ($menuItems as $item) {
            // Sprachgruppierung bei mehrsprachigen Seiten
            $langTag = $item->language ?? '*';
            $langLabel = '';
            
            if ($langTag !== '*' && isset($languages[$langTag])) {
                $langLabel = ' [' . strtoupper(substr($langTag, 0, 2)) . ']';
            } elseif ($langTag === '*') {
                $langLabel = ' [ALLE]';
            }
            
            // Neue Menügruppe
            if ($currentMenutype !== $item->menutype || $currentLang !== $langTag) {
                if ($currentMenutype !== '') {
                    $html[] = '</div>';
                }
                $currentMenutype = $item->menutype;
                $currentLang = $langTag;
                
                $groupLabel = strtoupper(htmlspecialchars($item->menutype));
                if ($langTag !== '*' && isset($languages[$langTag])) {
                    $groupLabel .= ' - ' . htmlspecialchars($languages[$langTag]);
                }
                
                $html[] = '<div style="margin-bottom:10px;">';
                $html[] = '<strong style="display:block;margin-bottom:6px;color:#0d6efd;border-bottom:1px solid #444;padding-bottom:3px;font-size:12px;">--- ' . $groupLabel . ' ---</strong>';
            }

            $itemId = (int) $item->id;
            $checked = in_array($itemId, $values) ? ' checked' : '';
            $indent = str_repeat('&nbsp;&nbsp;', max(0, $item->level - 1));

            $html[] = '<div style="display:flex;align-items:center;margin:3px 0;padding:3px 6px;background:#333;border-radius:3px;">';
            $html[] = '<input type="checkbox" id="' . $this->id . '_' . $itemId . '" name="' . $this->name . '[]" value="' . $itemId . '"' . $checked . ' style="width:16px;height:16px;margin-right:8px;cursor:pointer;accent-color:#198754;">';
            $html[] = '<label for="' . $this->id . '_' . $itemId . '" style="cursor:pointer;color:#ddd;font-size:12px;flex:1;">' . $indent . htmlspecialchars($item->title) . $langLabel . ' <span style="color:#666;font-size:10px;">(ID:' . $itemId . ')</span></label>';
            $html[] = '</div>';
        }

        if ($currentMenutype !== '') {
            $html[] = '</div>';
        }

        $html[] = '</div>';
        $html[] = '<div style="margin-top:6px;">';
        $html[] = '<button type="button" onclick="this.closest(\'.control-group\').querySelectorAll(\'input[type=checkbox]\').forEach(c=>c.checked=true)" style="padding:3px 8px;margin-right:4px;background:#198754;color:#fff;border:none;border-radius:3px;cursor:pointer;font-size:11px;">Alle</button>';
        $html[] = '<button type="button" onclick="this.closest(\'.control-group\').querySelectorAll(\'input[type=checkbox]\').forEach(c=>c.checked=false)" style="padding:3px 8px;background:#dc3545;color:#fff;border:none;border-radius:3px;cursor:pointer;font-size:11px;">Keine</button>';
        $html[] = '<span style="color:#888;font-size:11px;margin-left:10px;">✓ = Slider wird angezeigt</span>';
        $html[] = '</div>';

        return implode("\n", $html);
    }

    private function getSelectedValues(): array
    {
        $values = $this->value;
        if (empty($values)) return [];
        if (is_array($values)) return array_map('intval', array_filter($values));
        if (is_string($values)) {
            $decoded = json_decode($values, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return array_map('intval', array_filter($decoded));
            }
            return array_map('intval', array_filter(explode(',', $values)));
        }
        return [];
    }

    private function getMenuItems(): array
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->select([
                $db->quoteName('id'),
                $db->quoteName('title'),
                $db->quoteName('menutype'),
                $db->quoteName('level'),
                $db->quoteName('language')
            ])
            ->from($db->quoteName('#__menu'))
            ->where($db->quoteName('client_id') . ' = 0')
            ->where($db->quoteName('published') . ' = 1')
            ->where($db->quoteName('level') . ' > 0')
            ->order($db->quoteName('language') . ' ASC')
            ->order($db->quoteName('menutype') . ' ASC')
            ->order($db->quoteName('lft') . ' ASC');
        
        $db->setQuery($query);
        
        try {
            return $db->loadObjectList() ?: [];
        } catch (\Exception $e) {
            return [];
        }
    }
    
    private function getLanguages(): array
    {
        $languages = [];
        try {
            $langs = LanguageHelper::getContentLanguages();
            foreach ($langs as $lang) {
                $languages[$lang->lang_code] = $lang->title;
            }
        } catch (\Exception $e) {
            // Fallback
            $languages['de-DE'] = 'Deutsch';
            $languages['en-GB'] = 'English';
        }
        return $languages;
    }
}
