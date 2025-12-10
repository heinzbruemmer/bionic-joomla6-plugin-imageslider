<?php

namespace Bionic\Plugin\Content\ImageSlider\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Uri\Uri;
use Joomla\Event\SubscriberInterface;

final class ImageSlider extends CMSPlugin implements SubscriberInterface
{
    private static int $sliderCount = 0;

    public static function getSubscribedEvents(): array
    {
        return ['onContentPrepare' => 'onContentPrepare'];
    }

    public function onContentPrepare(ContentPrepareEvent $event): void
    {
        $context = $event->getContext();
        $article = $event->getItem();

        if (!in_array($context, ['com_content.article', 'com_content.featured', 'com_content.category'])) {
            return;
        }

        if (!is_object($article) || !isset($article->text)) {
            return;
        }

        if (strpos($article->text, '{imageslideroff}') !== false) {
            $article->text = str_replace(['{imageslideroff}', '{imageslider}'], '', $article->text);
            return;
        }

        $activeMenuId = $this->getActiveMenuId();
        $activeSet = $this->findActiveSet($activeMenuId);

        if ($activeSet === null) {
            $article->text = str_replace('{imageslider}', '', $article->text);
            return;
        }

        $images = $this->getImagesForSet($activeSet);

        if (empty($images)) {
            $article->text = str_replace('{imageslider}', '', $article->text);
            return;
        }

        $settings = $this->getSettingsForSet($activeSet);
        $sliderHtml = $this->renderSlider($images, $settings);
        $position = $settings['position'];

        if ($position === 'placeholder') {
            if (strpos($article->text, '{imageslider}') !== false) {
                $article->text = str_replace('{imageslider}', $sliderHtml, $article->text);
            }
        } else {
            $article->text = str_replace('{imageslider}', '', $article->text);
            if (strpos($position, 'top') === 0) {
                $article->text = $sliderHtml . $article->text;
            } else {
                $article->text = $article->text . $sliderHtml;
            }
        }
    }

    private function getActiveMenuId(): int
    {
        $app = Factory::getApplication();
        if ($app->isClient('administrator')) {
            return 0;
        }
        $menu = $app->getMenu();
        $activeMenu = $menu->getActive();
        return $activeMenu ? (int) $activeMenu->id : 0;
    }

    private function findActiveSet(int $menuId): ?int
    {
        for ($set = 1; $set <= 5; $set++) {
            if (!(bool) $this->params->get("set{$set}_enabled", $set === 1 ? 1 : 0)) {
                continue;
            }

            $assignedMenus = $this->getAssignedMenus($set);

            if (empty($assignedMenus)) {
                return $set;
            }

            if (in_array($menuId, $assignedMenus)) {
                return $set;
            }
        }
        return null;
    }

    private function getAssignedMenus(int $set): array
    {
        $menus = $this->params->get("set{$set}_menus", []);
        
        if (is_string($menus) && !empty($menus)) {
            $decoded = json_decode($menus, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $menus = $decoded;
            } else {
                $menus = explode(',', $menus);
            }
        }
        
        if (!is_array($menus)) {
            $menus = $menus ? [$menus] : [];
        }

        return array_map('intval', array_filter($menus));
    }

    private function getImagesForSet(int $set): array
    {
        $images = [];
        $prefix = "set{$set}_";

        for ($i = 1; $i <= 5; $i++) {
            $imagePath = $this->params->get($prefix . "image{$i}", '');
            if (empty($imagePath)) {
                continue;
            }
            $images[] = [
                'src'   => Uri::root() . $imagePath,
                'link'  => $this->params->get($prefix . "image{$i}_link", ''),
                'alt'   => $this->params->get($prefix . "image{$i}_alt", "Bild {$i}"),
                'title' => $this->params->get($prefix . "image{$i}_title", ''),
            ];
        }
        return $images;
    }

    private function getSettingsForSet(int $set): array
    {
        $prefix = "set{$set}_";
        $useOverride = (bool) $this->params->get($prefix . 'override', 0);

        if ($useOverride) {
            return [
                'position'   => $this->params->get($prefix . 'position', 'placeholder'),
                'width'      => (int) $this->params->get($prefix . 'width', 100),
                'height'     => $this->params->get($prefix . 'height', '400px'),
                'interval'   => (int) $this->params->get($prefix . 'interval', 5000),
                'transition' => (int) $this->params->get('default_transition', 500),
            ];
        }

        return [
            'position'   => $this->params->get('default_position', 'placeholder'),
            'width'      => (int) $this->params->get('default_width', 100),
            'height'     => $this->params->get('default_height', '400px'),
            'interval'   => (int) $this->params->get('default_interval', 5000),
            'transition' => (int) $this->params->get('default_transition', 500),
        ];
    }

    private function renderSlider(array $images, array $settings): string
    {
        self::$sliderCount++;
        $sliderId = 'bionic-slider-' . self::$sliderCount;

        $width           = $settings['width'] . '%';
        $height          = $settings['height'];
        $interval        = $settings['interval'];
        $transitionSpeed = $settings['transition'];
        $position        = $settings['position'];
        
        $showNav         = (bool) $this->params->get('show_navigation', 1);
        $showDots        = (bool) $this->params->get('show_dots', 1);
        $autoplay        = (bool) $this->params->get('autoplay', 1);
        $pauseOnHover    = (bool) $this->params->get('pause_on_hover', 1);
        $showTitle       = (bool) $this->params->get('show_title', 1);
        $titlePosition   = $this->params->get('title_position', 'bottom-left');
        
        $borderRadius    = $this->params->get('border_radius', '0px');
        $navColor        = $this->params->get('nav_color', '#ffffff');
        $navBgColor      = $this->params->get('nav_bg_color', '#000000');
        $dotColor        = $this->params->get('dot_color', '#cccccc');
        $dotActiveColor  = $this->params->get('dot_active_color', '#0066cc');
        $titleColor      = $this->params->get('title_color', '#ffffff');
        $titleBgColor    = $this->params->get('title_bg_color', '#000000');
        $titleBgOpacity  = (int) $this->params->get('title_bg_opacity', 70);

        $css = $this->generateCSS($sliderId, $width, $height, $transitionSpeed, $borderRadius, $navColor, $navBgColor, $dotColor, $dotActiveColor, $titlePosition, $titleColor, $titleBgColor, $titleBgOpacity, $position);

        $slidesHtml = '';
        foreach ($images as $index => $image) {
            $activeClass = $index === 0 ? ' active' : '';
            $imgTag = '<img src="' . htmlspecialchars($image['src']) . '" alt="' . htmlspecialchars($image['alt']) . '">';

            $titleHtml = '';
            if ($showTitle && !empty($image['title'])) {
                $titleHtml = '<div class="bionic-slider-title">' . htmlspecialchars($image['title']) . '</div>';
            }

            if (!empty($image['link'])) {
                $slidesHtml .= '<div class="bionic-slide' . $activeClass . '"><a href="' . htmlspecialchars($image['link']) . '">' . $imgTag . '</a>' . $titleHtml . '</div>';
            } else {
                $slidesHtml .= '<div class="bionic-slide' . $activeClass . '">' . $imgTag . $titleHtml . '</div>';
            }
        }

        $navHtml = '';
        if ($showNav && count($images) > 1) {
            $navHtml = '<button class="bionic-slider-nav bionic-slider-prev">&#10094;</button><button class="bionic-slider-nav bionic-slider-next">&#10095;</button>';
        }

        $dotsHtml = '';
        if ($showDots && count($images) > 1) {
            $dotsHtml = '<div class="bionic-slider-dots">';
            foreach ($images as $index => $img) {
                $activeClass = $index === 0 ? ' active' : '';
                $dotsHtml .= '<button class="bionic-slider-dot' . $activeClass . '" data-index="' . $index . '"></button>';
            }
            $dotsHtml .= '</div>';
        }

        $js = $this->generateJS($sliderId, count($images), $interval, $autoplay, $pauseOnHover);

        return '<style>' . $css . '</style><div id="' . $sliderId . '" class="bionic-slider"><div class="bionic-slider-wrapper">' . $slidesHtml . '</div>' . $navHtml . $dotsHtml . '</div><script>' . $js . '</script>';
    }

    private function generateCSS(string $sliderId, string $width, string $height, int $transitionSpeed, string $borderRadius, string $navColor, string $navBgColor, string $dotColor, string $dotActiveColor, string $titlePosition, string $titleColor, string $titleBgColor, int $titleBgOpacity, string $sliderPosition): string
    {
        $titlePosCSS = $this->getTitlePositionCSS($titlePosition);
        $sliderAlignment = $this->getSliderAlignmentCSS($sliderPosition);
        
        $bgOpacity = $titleBgOpacity / 100;
        $titleBgRGB = $this->hexToRgb($titleBgColor);
        $titleBgRGBA = "rgba({$titleBgRGB['r']},{$titleBgRGB['g']},{$titleBgRGB['b']},{$bgOpacity})";
        
        $navBgRGB = $this->hexToRgb($navBgColor);
        $navBgRGBA = "rgba({$navBgRGB['r']},{$navBgRGB['g']},{$navBgRGB['b']},0.5)";
        $navBgHover = "rgba({$navBgRGB['r']},{$navBgRGB['g']},{$navBgRGB['b']},0.8)";

        return "#{$sliderId}{position:relative;width:{$width};max-width:100%;{$sliderAlignment}overflow:hidden;border-radius:{$borderRadius}}#{$sliderId} .bionic-slider-wrapper{position:relative;width:100%;height:{$height}}#{$sliderId} .bionic-slide{position:absolute;top:0;left:0;width:100%;height:100%;opacity:0;transition:opacity {$transitionSpeed}ms ease;z-index:1}#{$sliderId} .bionic-slide.active{opacity:1;z-index:2}#{$sliderId} .bionic-slide img{width:100%;height:100%;object-fit:cover}#{$sliderId} .bionic-slide a{display:block;width:100%;height:100%}#{$sliderId} .bionic-slider-title{position:absolute;{$titlePosCSS}padding:12px 20px;background:{$titleBgRGBA};color:{$titleColor};font-size:1.1em;z-index:3;border-radius:4px}#{$sliderId} .bionic-slider-nav{position:absolute;top:50%;transform:translateY(-50%);z-index:10;background:{$navBgRGBA};color:{$navColor};border:none;padding:15px 12px;cursor:pointer;font-size:18px;transition:background .3s}#{$sliderId} .bionic-slider-nav:hover{background:{$navBgHover}}#{$sliderId} .bionic-slider-prev{left:10px}#{$sliderId} .bionic-slider-next{right:10px}#{$sliderId} .bionic-slider-dots{position:absolute;bottom:15px;left:50%;transform:translateX(-50%);z-index:10;display:flex;gap:8px}#{$sliderId} .bionic-slider-dot{width:12px;height:12px;border-radius:50%;border:2px solid {$dotActiveColor};background:{$dotColor};cursor:pointer;padding:0}#{$sliderId} .bionic-slider-dot.active{background:{$dotActiveColor}}";
    }

    private function getTitlePositionCSS(string $position): string
    {
        $positions = [
            'top-left' => 'top:15px;left:15px;',
            'top-center' => 'top:15px;left:50%;transform:translateX(-50%);',
            'top-right' => 'top:15px;right:15px;',
            'bottom-left' => 'bottom:15px;left:15px;',
            'bottom-center' => 'bottom:15px;left:50%;transform:translateX(-50%);',
            'bottom-right' => 'bottom:15px;right:15px;',
        ];
        return $positions[$position] ?? $positions['bottom-left'];
    }

    private function getSliderAlignmentCSS(string $position): string
    {
        if (strpos($position, '-left') !== false) {
            return 'margin:0 auto 20px 0;';
        } elseif (strpos($position, '-right') !== false) {
            return 'margin:0 0 20px auto;';
        }
        return 'margin:0 auto 20px auto;';
    }

    private function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        return [
            'r' => hexdec(substr($hex, 0, 2)),
            'g' => hexdec(substr($hex, 2, 2)),
            'b' => hexdec(substr($hex, 4, 2)),
        ];
    }

    private function generateJS(string $sliderId, int $slideCount, int $interval, bool $autoplay, bool $pauseOnHover): string
    {
        $autoplayJs = $autoplay ? 'true' : 'false';
        $pauseJs = $pauseOnHover ? 'true' : 'false';

        return "(function(){var s=document.getElementById('{$sliderId}');if(!s)return;var slides=s.querySelectorAll('.bionic-slide'),dots=s.querySelectorAll('.bionic-slider-dot'),prev=s.querySelector('.bionic-slider-prev'),next=s.querySelector('.bionic-slider-next'),cur=0,cnt={$slideCount},intv={$interval},auto={$autoplayJs},pause={$pauseJs},timer=null;function show(i){i>=cnt&&(i=0);i<0&&(i=cnt-1);cur=i;slides.forEach(function(sl,j){sl.classList.toggle('active',j===cur)});dots.forEach(function(d,j){d.classList.toggle('active',j===cur)})}function nxt(){show(cur+1)}function prv(){show(cur-1)}function start(){auto&&cnt>1&&(stop(),timer=setInterval(nxt,intv))}function stop(){timer&&(clearInterval(timer),timer=null)}prev&&prev.addEventListener('click',function(){prv();start()});next&&next.addEventListener('click',function(){nxt();start()});dots.forEach(function(d){d.addEventListener('click',function(){show(parseInt(this.dataset.index));start()})});if(pause){s.addEventListener('mouseenter',stop);s.addEventListener('mouseleave',start)}start()})();";
    }
}
