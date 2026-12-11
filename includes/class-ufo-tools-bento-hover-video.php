<?php
/**
 * Vidéo au survol des cartes : champ de l'éditeur et lecture de la vidéo.
 *
 * Chaque contenu d'un type que le bloc peut afficher (types publics, dans
 * l'API REST) reçoit une méta `_ufo_featured_video` : l'ID d'une vidéo de la
 * médiathèque, choisie dans le panneau « Vidéo au survol » de la colonne
 * Document (src/hover-video/index.js). render.php la joue au survol de la
 * carte, par-dessus l'image mise en avant (view.js).
 *
 * Le filtre `ufo_bento_hover_video_url( $url, $post_id )` reçoit l'URL de
 * cette vidéo (ou '') : un thème peut la fournir ou la remplacer.
 *
 * Nom de méta historique (`_ufo_featured_video`, d'abord enregistré par le
 * thème StJo Nay) conservé : les vidéos déjà choisies restent valides.
 *
 * @package UfoToolsBento
 */

if (!defined("ABSPATH")) {
    exit();
}

if (!class_exists('Ufo_Tools_Bento_Hover_Video')) {

    /**
     * Méta de la vidéo de survol, son panneau dans l'éditeur et son URL.
     */
    class Ufo_Tools_Bento_Hover_Video
    {
        /**
         * Clé de la méta : ID de la pièce jointe vidéo.
         */
        const META = '_ufo_featured_video';

        /**
         * Accroche l'enregistrement de la méta et le script de l'éditeur.
         */
        public static function register_hooks()
        {
            // Priorité 20 : après l'enregistrement des types personnalisés.
            add_action('init', array(__CLASS__, 'register_meta'), 20);
            add_action('enqueue_block_editor_assets', array(__CLASS__, 'enqueue_editor'));
        }

        /**
         * Types de contenu concernés : ceux que le bloc peut afficher (même
         * règle que ufo_bento_is_allowed_post_type() dans render.php).
         *
         * @return string[]
         */
        public static function post_types()
        {
            $excluded = array('attachment', 'wp_block', 'wp_template', 'wp_template_part', 'wp_navigation');
            $types = array();
            foreach (get_post_types(array('show_in_rest' => true), 'objects') as $name => $object) {
                if (!in_array($name, $excluded, true) && is_post_type_viewable($object)) {
                    $types[] = $name;
                }
            }
            return $types;
        }

        /**
         * Enregistre la méta pour chaque type, exposée à l'éditeur. Le type
         * doit gérer les champs personnalisés pour que l'API REST l'expose.
         */
        public static function register_meta()
        {
            foreach (self::post_types() as $post_type) {
                if (!post_type_supports($post_type, 'custom-fields')) {
                    add_post_type_support($post_type, 'custom-fields');
                }
                register_post_meta($post_type, self::META, array(
                    'show_in_rest'      => true,
                    'single'            => true,
                    'type'              => 'integer',
                    'default'           => 0,
                    'sanitize_callback' => array(__CLASS__, 'sanitize'),
                    'auth_callback'     => array(__CLASS__, 'can_edit'),
                ));
            }
        }

        /**
         * Garde l'ID d'une pièce jointe vidéo, 0 pour tout le reste.
         *
         * @param mixed $value Valeur reçue.
         * @return int
         */
        public static function sanitize($value)
        {
            $id = absint($value);
            return ($id && wp_attachment_is('video', $id)) ? $id : 0;
        }

        /**
         * Seuls ceux qui peuvent modifier le contenu changent sa vidéo.
         *
         * @param bool   $allowed   Autorisation par défaut.
         * @param string $meta_key  Clé de la méta.
         * @param int    $object_id ID du contenu.
         * @return bool
         */
        public static function can_edit($allowed, $meta_key, $object_id)
        {
            return current_user_can('edit_post', $object_id);
        }

        /**
         * URL de la vidéo de survol d'un contenu, '' sans vidéo. Passe par le
         * filtre `ufo_bento_hover_video_url`.
         *
         * @param int $post_id ID du contenu.
         * @return string
         */
        public static function url($post_id)
        {
            $video_id = self::sanitize(get_post_meta($post_id, self::META, true));
            $url = $video_id ? (string) wp_get_attachment_url($video_id) : '';

            /**
             * URL de la vidéo jouée au survol de la carte d'un contenu.
             *
             * @param string $url     Vidéo choisie dans l'éditeur, ou ''.
             * @param int    $post_id ID du contenu.
             */
            return (string) apply_filters('ufo_bento_hover_video_url', $url, $post_id);
        }

        /**
         * Panneau « Vidéo au survol » de la colonne Document.
         */
        public static function enqueue_editor()
        {
            // Éditeur d'un contenu seulement (pas les widgets ni l'éditeur
            // du site, où wp-editor n'a pas sa place).
            $screen = function_exists('get_current_screen') ? get_current_screen() : null;
            if (!$screen || 'post' !== $screen->base) {
                return;
            }

            $dir = plugin_dir_path(__DIR__) . 'build/hover-video/';
            if (!file_exists($dir . 'index.asset.php')) {
                return;
            }
            $asset = require $dir . 'index.asset.php';

            wp_enqueue_script(
                'ufo-tools-bento-hover-video',
                plugins_url('build/hover-video/index.js', __DIR__),
                $asset['dependencies'],
                $asset['version'],
                true
            );
        }
    }
}
