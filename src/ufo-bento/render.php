<?php
/**
 * Server-side rendering of the `ufo-blocks/ufo-bento` block.
 * Structure basée sur le template Tailwind Plus Bento Grid.
 *
 * Grille de 6 colonnes, 1 à 3 lignes ; chaque ligne partage ses 6 colonnes
 * entre ses éléments (1 → col-span-6, 2 → col-span-3, 3 → col-span-2).
 * Éléments par ligne : 1 → 1 | 2 → 2 | 3 → 2+1 | 4 → 2+2 | 5 → 2+3
 *                      6 → 3+3 | 7 → 2+3+2 | 8 → 3+2+3
 *
 * Contenus : les plus récents du type (filtrables par catégorie) ou une
 * sélection manuelle, dans l'ordre choisi (attribut `selectedPosts`).
 *
 * Variables disponibles : $attributes, $content, $block.
 */

if (!defined("ABSPATH")) {
    exit();
}

// Types de contenu : tout type public du site (pages, articles, CPT du thème).
// L'attribut vient du contenu du bloc : on ne requête jamais un type
// inexistant, non public ou absent de l'API REST (même règle que edit.js).
if (!function_exists('ufo_bento_is_allowed_post_type')) {
    function ufo_bento_is_allowed_post_type($post_type) {
        $excluded = array('attachment', 'wp_block', 'wp_template', 'wp_template_part', 'wp_navigation');
        $object   = get_post_type_object($post_type);

        return $object
            && !in_array($post_type, $excluded, true)
            && $object->show_in_rest
            && is_post_type_viewable($object);
    }
}

$post_type = isset($attributes['postType']) ? (string) $attributes['postType'] : 'page';
if (!ufo_bento_is_allowed_post_type($post_type)) {
    $post_type = 'page';
}

// Nombre maximal de cartes de la grille (même valeur que edit.js)
$max_posts = 8;

$posts_to_show = min($max_posts, max(1, absint($attributes['postsToShow'] ?? 5)));

// Sélection manuelle : identifiants uniques, dans l'ordre choisi
$selected_posts = array();
if (($attributes['mode'] ?? 'latest') === 'manual' && is_array($attributes['selectedPosts'] ?? null)) {
    $selected_posts = array_slice(
        array_values(array_unique(array_filter(array_map('absint', $attributes['selectedPosts'])))),
        0,
        $max_posts
    );
}

// Helper : couleurs de la palette theme.json assez sombres pour le texte blanc
// (contraste ≥ 4.5:1, WCAG AA). Mêmes règles que edit.js.
if (!function_exists('ufo_bento_contrast_with_white')) {
    function ufo_bento_contrast_with_white($hex) {
        $hex = ltrim((string) $hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (!preg_match('/^[0-9a-f]{6}$/i', $hex)) {
            return 0;
        }

        $luminance = 0;
        foreach (array(0.2126, 0.7152, 0.0722) as $i => $weight) {
            $channel = hexdec(substr($hex, $i * 2, 2)) / 255;
            $channel = $channel <= 0.03928 ? $channel / 12.92 : pow(($channel + 0.055) / 1.055, 2.4);
            $luminance += $weight * $channel;
        }

        return 1.05 / ($luminance + 0.05);
    }
}

if (!function_exists('ufo_bento_background_slugs')) {
    function ufo_bento_background_slugs() {
        $palette = wp_get_global_settings(array('color', 'palette', 'theme'));
        $slugs = array();
        foreach ((array) $palette as $color) {
            if (isset($color['slug'], $color['color']) && ufo_bento_contrast_with_white($color['color']) >= 4.5) {
                $slugs[] = $color['slug'];
            }
        }
        return $slugs;
    }
}

// Couleur de fond et du dégradé des cartes : un slug de la palette theme.json
$background_slugs = ufo_bento_background_slugs();
$background_color = isset($attributes['backgroundColor']) ? (string) $attributes['backgroundColor'] : 'tertiary';
if (!in_array($background_color, $background_slugs, true)) {
    $background_color = in_array('tertiary', $background_slugs, true) ? 'tertiary' : ($background_slugs[0] ?? '');
}
$background_value = $background_color
    ? 'var(--wp--preset--color--' . $background_color . ')'
    : '#000';

// Configuration des attributs du wrapper
$wrapper_attributes = get_block_wrapper_attributes(array(
    'class' => 'ufo-bento-container',
    'style' => '--ufo-bento-color: ' . $background_value . ';',
));

// Helper : taxonomie de catégories d'un type de contenu. La première taxonomie
// publique et hiérarchique, sinon la première publique (même règle que edit.js).
if (!function_exists('ufo_bento_taxonomy')) {
    function ufo_bento_taxonomy($post_type) {
        $candidates = array_filter(
            get_object_taxonomies($post_type, 'objects'),
            function ($taxonomy) {
                return $taxonomy->public && $taxonomy->show_in_rest;
            }
        );
        foreach ($candidates as $taxonomy) {
            if ($taxonomy->hierarchical) {
                return $taxonomy->name;
            }
        }
        $first = reset($candidates);

        return $first ? $first->name : '';
    }
}

// Helper : catégories d'un post (texte simple : le seul lien de la carte est le titre)
if (!function_exists('ufo_bento_get_categories')) {
    function ufo_bento_get_categories($post_id, $taxonomy) {
        if (!$taxonomy) {
            return '';
        }

        $terms = get_the_terms($post_id, $taxonomy);
        if (!$terms || is_wp_error($terms)) {
            return '';
        }

        $html = '';
        foreach ($terms as $term) {
            $html .= sprintf(
                '<span class="text-xs/4 font-semibold text-white bg-primary rounded-full px-2 py-px">%s</span> ',
                esc_html($term->name)
            );
        }
        return $html;
    }
}

// Helper : mise en page de la grille. Pour chaque élément, sa largeur
// (col-span) et l'arrondi des coins extérieurs de la grille. Classes écrites
// en entier pour que Tailwind les trouve.
if (!function_exists('ufo_bento_layout')) {
    function ufo_bento_layout($total) {
        $rows_by_total = array(
            1 => array(1),
            2 => array(2),
            3 => array(2, 1),
            4 => array(2, 2),
            5 => array(2, 3),
            6 => array(3, 3),
            7 => array(2, 3, 2),
            8 => array(3, 2, 3),
        );
        $spans = array(1 => 'md:col-span-6', 2 => 'md:col-span-3', 3 => 'md:col-span-2');
        $rows  = $rows_by_total[$total] ?? array();
        $last_row = count($rows) - 1;

        $layout = array();
        foreach ($rows as $row => $count) {
            for ($i = 0; $i < $count; $i++) {
                $corners = array();
                if ($row === 0 && $i === 0) {
                    $corners[] = 'max-md:rounded-t-4xl md:rounded-tl-4xl';
                }
                if ($row === 0 && $i === $count - 1) {
                    $corners[] = 'md:rounded-tr-4xl';
                }
                if ($row === $last_row && $i === 0) {
                    $corners[] = 'md:rounded-bl-4xl';
                }
                if ($row === $last_row && $i === $count - 1) {
                    $corners[] = 'max-md:rounded-b-4xl md:rounded-br-4xl';
                }
                $layout[] = array(
                    'row'     => $row,
                    'span'    => $spans[$count],
                    'corners' => implode(' ', $corners),
                );
            }
        }

        return $layout;
    }
}

// Helper : image de fond (aucune image si le contenu n'a pas d'image mise en avant,
// sauf si un thème en fournit une via le filtre `ufo_bento_default_image_url`)
if (!function_exists('ufo_bento_get_image')) {
    function ufo_bento_get_image($post_id, $is_above_fold, $col_span) {
        // Zoom au survol de la carte : même effet que le bloc Instantanés
        // (ufo-tools-instant). La carte (overflow-hidden) rogne l'image.
        $classes = 'not-prose absolute inset-0 -z-10 h-full w-full object-cover transition-transform duration-700 ease-out-soft group-hover:scale-105 motion-reduce:transition-none';

        if ($col_span === 'md:col-span-2') {
            $sizes = '(max-width: 767px) 100vw, (max-width: 1280px) 33vw, 313px';
        } elseif ($col_span === 'md:col-span-6') {
            $sizes = '(max-width: 1280px) 100vw, 940px';
        } else {
            $sizes = '(max-width: 767px) 100vw, (max-width: 1280px) 50vw, 469px';
        }

        if (has_post_thumbnail($post_id)) {
            return wp_get_attachment_image(get_post_thumbnail_id($post_id), 'large', false, array(
                'class'    => $classes,
                'alt'      => '',
                'decoding' => 'async',
                'loading'  => $is_above_fold ? 'eager' : 'lazy',
                'sizes'    => $sizes,
            ));
        }

        $default_url = apply_filters('ufo_bento_default_image_url', '', $post_id);
        if (!$default_url) {
            return '';
        }

        return sprintf(
            '<img src="%s" alt="" decoding="async"%s class="%s">',
            esc_url($default_url),
            $is_above_fold ? '' : ' loading="lazy"',
            esc_attr($classes)
        );
    }
}

// Helper : vidéo jouée au survol de la carte, par-dessus l'image. Vidéo choisie
// dans le panneau « Vidéo au survol » de l'éditeur, ou fournie par un thème
// avec le filtre `ufo_bento_hover_video_url`
// (includes/class-ufo-tools-bento-hover-video.php).
// Rien n'est téléchargé avant le premier survol (preload="none", URL dans
// data-src) : view.js la charge, la lance au survol de la souris ou au focus
// clavier et l'affiche (data-playing) une fois lancée. Sans image, pas de
// vidéo : la carte garde sa couleur unie.
if (!function_exists('ufo_bento_get_hover_video')) {
    function ufo_bento_get_hover_video($post_id, $image) {
        if (!$image) {
            return '';
        }

        $url = Ufo_Tools_Bento_Hover_Video::url($post_id);
        if (!$url) {
            return '';
        }

        return sprintf(
            '<video class="not-prose absolute inset-0 -z-10 h-full w-full object-cover opacity-0 transition-opacity duration-500 ease-out-soft data-playing:opacity-100 motion-reduce:hidden" muted loop playsinline preload="none" aria-hidden="true" data-ufo-bento-video data-src="%s"></video>',
            esc_url($url)
        );
    }
}

$taxonomy = ufo_bento_taxonomy($post_type);

// Catégorie filtrée : `category`, ou pour les blocs enregistrés avant la 1.1.0
// l'ancien attribut propre au type (pageCategory, postCategory, adminCategory).
$category = absint($attributes['category'] ?? 0);
if (!$category) {
    $legacy = array('page' => 'pageCategory', 'post' => 'postCategory');
    $category = absint($attributes[$legacy[$post_type] ?? 'adminCategory'] ?? 0);
}

// Arguments de la requête WP_Query
$args = array(
    'post_type'           => $post_type,
    'posts_per_page'      => $selected_posts ? count($selected_posts) : $posts_to_show,
    'post_status'         => 'publish',
    'has_password'        => false,
    'ignore_sticky_posts' => true,
    'no_found_rows'       => true,
);

if ($selected_posts) {
    // Sélection manuelle : seulement ces contenus, dans l'ordre choisi
    $args['post__in'] = $selected_posts;
    $args['orderby']  = 'post__in';
} elseif ($category && $taxonomy) {
    // Plus récents, filtrés par catégorie
    $args['tax_query'] = array(array(
        'taxonomy' => $taxonomy,
        'field'    => 'term_id',
        'terms'    => $category,
    ));
}

// La requête
$query = new WP_Query($args);
$bento_posts = $query->posts;
$total = count($bento_posts);

// Classes de la grille
$layout       = ufo_bento_layout($total);
$row_count    = $layout ? end($layout)['row'] + 1 : 0;
$grid_rows    = array(2 => ' md:grid-rows-2', 3 => ' md:grid-rows-3');
$grid_classes = 'ufo-bento-grid px-2 my-10 grid grid-cols-1 gap-4 sm:mt-16 md:grid-cols-6'
    . ($grid_rows[$row_count] ?? '');

// Bouton « Voir plus » : même structure que le bloc ufo-button (Ufo Tools
// Blocks), `.btn` + `.btn__icon`, pour que le thème le style comme ses autres
// boutons. Visuel seulement (aria-hidden) : le lien de la carte est le titre.
// Style principal ou secondaire au choix (réglage « Style du bouton »).
// Filtre `ufo_bento_button_classes` : classes du bouton selon le thème
// (par exemple `is-style-light` sur un fond foncé).
// Style choisi dans l'éditeur (attribut `buttonStyle`) : `primary` ou `secondary`,
// liste fermée (la valeur vient du contenu du bloc, comme `postType`).
$button_style = in_array($attributes['buttonStyle'] ?? 'secondary', array('primary', 'secondary'), true)
    ? $attributes['buttonStyle']
    : 'secondary';

$button_classes = (string) apply_filters(
    'ufo_bento_button_classes',
    'btn is-style-' . $button_style . ' not-prose inline-flex items-center gap-2 no-underline mt-4 self-start',
    $attributes
);

// Génération des items via array_map
// Niveau des titres des cartes (h2 par défaut, h3 ou h4 sous un titre de section).
$title_level = in_array((int) ($attributes['titleLevel'] ?? 2), array(2, 3, 4), true)
    ? (int) $attributes['titleLevel']
    : 2;
$title_tag = 'h' . $title_level;

// Bloc placé plus bas dans la page : toutes les images en chargement différé.
// Sinon, les 4 premières sont chargées tout de suite (bloc en haut de page).
$lazy_images = !empty($attributes['lazyImages']);

$items = array_map(function ($post, $index) use ($layout, $taxonomy, $button_classes, $title_tag, $lazy_images) {
    $post_id = $post->ID;

    $col_span   = $layout[$index]['span'];
    $corners    = $layout[$index]['corners'];
    $image      = ufo_bento_get_image($post_id, !$lazy_images && $index < 4, $col_span);
    $video      = ufo_bento_get_hover_video($post_id, $image);
    $categories = ufo_bento_get_categories($post_id, $taxonomy);
    $excerpt    = wp_trim_words(
        $post->post_excerpt ?: strip_shortcodes(excerpt_remove_blocks($post->post_content)),
        20,
        '&hellip;'
    );

    $categories_block = $categories
        ? sprintf('<div class="not-prose mb-2 flex flex-wrap gap-1">%s</div>', $categories)
        : '';

    // Carte entièrement cliquable via le lien du titre étendu (span absolute
    // inset-0) : un seul lien par carte, nommé par le titre.
    return sprintf(
        '<article class="group relative isolate flex min-h-120 flex-col justify-end overflow-hidden rounded-lg bg-(--ufo-bento-color) p-10 pt-4 text-white has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-primary %s %s">
            %s%s
            <div class="absolute inset-0 -z-10 bg-linear-to-t from-(--ufo-bento-color) via-(--ufo-bento-color)/50" aria-hidden="true"></div>
            <div class="absolute inset-0 -z-10 rounded-[inherit] ring-1 ring-inset ring-(--ufo-bento-color)/10" aria-hidden="true"></div>
            %s
            <%s class="not-prose text-xl/7 font-sans font-semibold text-white line-clamp-2">
                <a href="%s" class="not-prose no-underline text-white focus-visible:outline-none" rel="bookmark">
                    <span class="absolute inset-0" aria-hidden="true"></span>
                    %s
                </a>
            </%s>
            <p class="not-prose mt-2 mb-0 px-0 max-w-lg line-clamp-2 text-sm/6 text-white">%s</p>
            <span class="%s" aria-hidden="true">
                <span>%s</span>
                <span class="btn__icon h-4 w-4 flex items-center justify-center group-hover:scale-110 transition duration-700 ease-in-out motion-reduce:transition-none">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-chevron-right stroke-current size-4" focusable="false">
                        <path d="m9 18 6-6-6-6"></path>
                    </svg>
                </span>
            </span>
        </article>',
        esc_attr($col_span),
        esc_attr($corners),
        $image,
        $video,
        $categories_block,
        $title_tag,
        esc_url(get_permalink($post_id)),
        esc_html(get_the_title($post_id)),
        $title_tag,
        esc_html(html_entity_decode($excerpt, ENT_QUOTES, get_bloginfo('charset'))),
        esc_attr($button_classes),
        esc_html__('Voir plus', 'ufo-tools-bento')
    );
}, $bento_posts, array_keys($bento_posts));

// Rendu final
if ($total > 0) {
    printf(
        '<div %s><div class="%s">%s</div></div>',
        $wrapper_attributes, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        esc_attr($grid_classes),
        implode('', $items) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    );
} else {
    $labels     = get_post_type_labels(get_post_type_object($post_type));
    $no_content = $labels->not_found ?: __('Aucun contenu trouvé.', 'ufo-tools-bento');
    printf(
        '<div %s><p>%s</p></div>',
        $wrapper_attributes, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        esc_html($no_content)
    );
}
