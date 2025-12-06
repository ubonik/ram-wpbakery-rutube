<?php
/**
 * Plugin Name: Ram WPBakery RuTube Player
 * Description: Элемент RuTube с кастомным превью, автоматическим превью через API и заглушкой
 * Version: 1.2
 * Author: Вы
 */

defined('ABSPATH') || exit;

if (!class_exists('Ram_Wpbakery_Rutube')) {

    class Ram_Wpbakery_Rutube {

        private $plugin_url;

        public function __construct() {
            $this->plugin_url = plugin_dir_url(__FILE__);
            add_action('vc_before_init', [$this, 'register_vc_element']);
            add_shortcode('rutube_lazy', [$this, 'render_shortcode']);
            add_action('wp_enqueue_scripts', [$this, 'maybe_enqueue_script']);
        }

        /**
         * Регистрация элемента в WPBakery
         */
        public function register_vc_element() {
            if (!function_exists('vc_map')) {
                return;
            }

            vc_map([
                'name'        => 'RuTube с превью',
                'base'        => 'rutube_lazy',
                'category'    => 'Медиа',
                'description' => 'Ленивая загрузка RuTube. Превью — опционально (если не указано, берётся через API RuTube)',
                'params'      => [
                    [
                        'type'        => 'textfield',
                        'heading'     => 'ID видео RuTube',
                        'param_name'  => 'video_id',
                        'description' => 'Например: a673c9a269a2a3cca25476fe04624647',
                    ],
                    [
                        'type'        => 'attach_image',
                        'heading'     => 'Своё превью (опционально)',
                        'param_name'  => 'preview_image_id',
                        'description' => 'Если не указано — будет загружено превью с RuTube (включая ручные превью)',
                    ],
                    [
                        'type'        => 'textfield',
                        'heading'     => 'Ширина (px)',
                        'param_name'  => 'width',
                        'value'       => '720',
                    ],
                    [
                        'type'        => 'textfield',
                        'heading'     => 'Высота (px)',
                        'param_name'  => 'height',
                        'value'       => '405',
                    ],
                ],
            ]);
        }

        /**
         * Вывод шорткода
         */
        public function render_shortcode($atts) {
            $atts = shortcode_atts([
                'video_id'         => '',
                'preview_image_id' => '',
                'width'            => '720',
                'height'           => '405',
            ], $atts);

            if (empty($atts['video_id'])) {
                return '<!-- Ram: RuTube — не указан ID видео -->';
            }

            $preview_url = '';

            // 1. Приоритет: кастомное изображение из WPBakery
            if (!empty($atts['preview_image_id'])) {
                $preview_url = wp_get_attachment_image_url($atts['preview_image_id'], 'full');
            }

            // 2. Если не задано — используем официальный API RuTube
            if (empty($preview_url)) {
                $preview_url = 'https://rutube.ru/api/video/' . sanitize_key($atts['video_id']) . '/thumbnail/?redirect=1';
            }

            $output = '<div class="ram_rutube_lazy" 
                            data-video-id="' . esc_attr($atts['video_id']) . '"
                            data-width="' . esc_attr($atts['width']) . '"
                            data-height="' . esc_attr($atts['height']) . '"
                            style="max-width:' . esc_attr($atts['width']) . 'px; margin: 0 auto 20px;">';

            $output .= '<img src="' . esc_url($preview_url) . '" 
                             alt="Превью RuTube видео" 
                             onerror="this.onerror=null;this.src=\'' . esc_url($this->plugin_url . 'placeholder.jpg') . '\'"
                             style="width:100%; height:auto; display:block;">';

            $output .= '</div>';

            return $output;
        }

        /**
         * Подключить JS, только если шорткод есть на странице
         */
        public function maybe_enqueue_script() {
            if (is_admin() || !is_singular()) {
                return;
            }

            global $post;
            if (is_a($post, 'WP_Post') && has_shortcode($post->post_content, 'rutube_lazy')) {
                $this->add_inline_script();
            }
        }

        /**
         * Lazy-load: замена картинки на iframe по клику
         */
        private function add_inline_script() {
            wp_add_inline_script('jquery', '
                jQuery(document).ready(function($) {
                    $(document).on("click", ".ram_rutube_lazy", function() {
                        const $el = $(this);
                        const videoId = $el.data("video-id");
                        const width = $el.data("width") || 720;
                        const height = $el.data("height") || 405;

                        const iframe = $("<iframe>", {
                            src: "https://rutube.ru/play/embed/" + videoId + "/",
                            width: width,
                            height: height,
                            allow: "clipboard-write; autoplay",
                            allowfullscreen: true,
                            css: {
                                border: "none",
                                width: "100%",
                                height: "auto",
                                aspectRatio: "16 / 9"
                            },
                            attr: {
                                loading: "lazy"
                            }
                        });

                        $el.replaceWith(iframe);
                    });
                });
            ', 'after');
        }
    }

    new Ram_Wpbakery_Rutube();
}