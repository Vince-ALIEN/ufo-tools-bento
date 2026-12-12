import { __ } from '@wordpress/i18n';
import {
    useBlockProps,
    InspectorControls,
    PanelColorSettings,
    useSettings,
} from '@wordpress/block-editor';
import {
    Button,
    ComboboxControl,
    Disabled,
    PanelBody,
    RangeControl,
    SelectControl,
    ToggleControl,
} from '@wordpress/components';
import { useDebounce } from '@wordpress/compose';
import { useSelect } from '@wordpress/data';
import { useState } from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';
import { store as coreStore } from '@wordpress/core-data';
import ServerSideRender from '@wordpress/server-side-render';

// Types jamais proposés (mêmes exclusions que render.php)
const EXCLUDED_POST_TYPES = [
    'attachment',
    'wp_block',
    'wp_template',
    'wp_template_part',
    'wp_navigation',
];

// Nombre maximal de cartes de la grille (même valeur que render.php)
const MAX_POSTS = 8;

// Anciens attributs de catégorie, propres au type (blocs d'avant la 1.1.0)
const LEGACY_CATEGORY = { page: 'pageCategory', post: 'postCategory' };
const legacyCategoryAttribute = (postType) => LEGACY_CATEGORY[postType] ?? 'adminCategory';

// Taxonomie de catégories : la première publique et hiérarchique, sinon la
// première publique (même règle que render.php)
function pickTaxonomy(taxonomies) {
    const candidates = (taxonomies ?? []).filter((tax) => tax.visibility?.public);
    return candidates.find((tax) => tax.hierarchical) ?? candidates[0] ?? null;
}

// Contraste avec le texte blanc des cartes (mêmes règles que render.php)
function contrastWithWhite(color) {
    let hex = String(color).replace('#', '');
    if (hex.length === 3) {
        hex = hex.replace(/./g, '$&$&');
    }
    if (!/^[0-9a-f]{6}$/i.test(hex)) {
        return 0;
    }

    const luminance = [0.2126, 0.7152, 0.0722].reduce((sum, weight, i) => {
        const channel = parseInt(hex.substr(i * 2, 2), 16) / 255;
        return (
            sum +
            weight *
                (channel <= 0.03928 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4)
        );
    }, 0);

    return 1.05 / (luminance + 0.05);
}

const postTitle = (post) =>
    decodeEntities(post.title?.rendered ?? '') || __('(sans titre)', 'ufo-tools-bento');

// Sélection manuelle : recherche parmi les contenus publiés du type, puis
// liste ordonnable (l'ordre de la liste est celui de la grille)
function SelectedPostsControl({ postType, value, onChange }) {
    const [search, setSearch] = useState('');
    const debouncedSetSearch = useDebounce(setSearch, 300);

    const { selected, results } = useSelect(
        (select) => {
            const { getEntityRecords } = select(coreStore);
            return {
                selected: value.length
                    ? getEntityRecords('postType', postType, {
                          include: value,
                          per_page: value.length,
                          _fields: 'id,title',
                      })
                    : [],
                results: getEntityRecords('postType', postType, {
                    search,
                    per_page: 20,
                    _fields: 'id,title',
                }),
            };
        },
        [postType, value, search]
    );

    const titles = Object.fromEntries((selected ?? []).map((post) => [post.id, postTitle(post)]));
    const options = (results ?? [])
        .filter((post) => !value.includes(post.id))
        .map((post) => ({ value: String(post.id), label: postTitle(post) }));

    const move = (index, offset) => {
        const next = [...value];
        [next[index], next[index + offset]] = [next[index + offset], next[index]];
        onChange(next);
    };

    return (
        <div className="ufo-bento-selected-posts">
            {value.length < MAX_POSTS ? (
                <ComboboxControl
                    __nextHasNoMarginBottom
                    __next40pxDefaultSize
                    label={__('Ajouter un contenu', 'ufo-tools-bento')}
                    help={__('Tapez pour rechercher par titre.', 'ufo-tools-bento')}
                    value={null}
                    options={options}
                    onFilterValueChange={debouncedSetSearch}
                    onChange={(id) => id && onChange([...value, Number(id)])}
                />
            ) : (
                <p className="components-base-control__help">
                    {__('Maximum atteint : 8 contenus.', 'ufo-tools-bento')}
                </p>
            )}

            {value.length > 0 && (
                <ol className="ufo-bento-selected-posts__list">
                    {value.map((id, index) => (
                        <li key={id} className="ufo-bento-selected-posts__item">
                            <span className="ufo-bento-selected-posts__title">
                                {titles[id] ?? (selected ? `#${id}` : '…')}
                            </span>
                            <Button
                                size="small"
                                icon="arrow-up-alt2"
                                label={__('Monter', 'ufo-tools-bento')}
                                disabled={index === 0}
                                accessibleWhenDisabled
                                onClick={() => move(index, -1)}
                            />
                            <Button
                                size="small"
                                icon="arrow-down-alt2"
                                label={__('Descendre', 'ufo-tools-bento')}
                                disabled={index === value.length - 1}
                                accessibleWhenDisabled
                                onClick={() => move(index, 1)}
                            />
                            <Button
                                size="small"
                                icon="no-alt"
                                label={__('Retirer', 'ufo-tools-bento')}
                                isDestructive
                                onClick={() => onChange(value.filter((other) => other !== id))}
                            />
                        </li>
                    ))}
                </ol>
            )}
        </div>
    );
}

export default function Edit({ attributes, setAttributes }) {
    const { postType, postsToShow, backgroundColor, mode, selectedPosts } = attributes;
    const isManual = mode === 'manual';

    // Palette du thème, limitée aux couleurs lisibles sous du texte blanc (AA)
    const [themePalette] = useSettings('color.palette.theme');
    const backgroundColors = (themePalette ?? []).filter(
        (color) => contrastWithWhite(color.color) >= 4.5
    );
    const currentBackground = backgroundColors.find((color) => color.slug === backgroundColor);
    const currentCategory =
        attributes.category || attributes[legacyCategoryAttribute(postType)] || 0;

    const { postTypeOptions, taxonomy, categories } = useSelect(
        (select) => {
            const { getPostTypes, getEntityRecords } = select(coreStore);

            const options = (getPostTypes({ per_page: -1 }) ?? [])
                .filter((type) => type.viewable && !EXCLUDED_POST_TYPES.includes(type.slug))
                .map((type) => ({ value: type.slug, label: type.name }));
            // Type enregistré mais absent du site : on le garde pour ne pas vider le menu
            if (!options.some((option) => option.value === postType)) {
                options.push({ value: postType, label: postType });
            }

            const tax = pickTaxonomy(
                getEntityRecords('root', 'taxonomy', { type: postType, per_page: -1 })
            );

            return {
                postTypeOptions: options,
                taxonomy: tax,
                categories: tax
                    ? getEntityRecords('taxonomy', tax.slug, { per_page: -1, _fields: 'id,name' })
                    : [],
            };
        },
        [postType]
    );

    const blockProps = useBlockProps();

    return (
        <div {...blockProps}>
            <InspectorControls>
                <PanelBody title={__('Réglages', 'ufo-tools-bento')}>
                    <SelectControl
                        __nextHasNoMarginBottom
                        label={__('Type de contenu', 'ufo-tools-bento')}
                        value={postType}
                        options={postTypeOptions}
                        onChange={(value) =>
                            setAttributes({
                                postType: value,
                                category: 0,
                                pageCategory: 0,
                                postCategory: 0,
                                adminCategory: 0,
                                selectedPosts: [],
                            })
                        }
                    />

                    <SelectControl
                        __nextHasNoMarginBottom
                        label={__('Contenus affichés', 'ufo-tools-bento')}
                        value={isManual ? 'manual' : 'latest'}
                        options={[
                            { value: 'latest', label: __('Les plus récents', 'ufo-tools-bento') },
                            { value: 'manual', label: __('Choisis un par un', 'ufo-tools-bento') },
                        ]}
                        onChange={(value) => setAttributes({ mode: value })}
                    />

                    {isManual && (
                        <SelectedPostsControl
                            postType={postType}
                            value={selectedPosts ?? []}
                            onChange={(value) => setAttributes({ selectedPosts: value })}
                        />
                    )}

                    {!isManual && categories?.length > 0 && (
                        <SelectControl
                            __nextHasNoMarginBottom
                            label={taxonomy.labels?.singular_name ?? taxonomy.name}
                            value={currentCategory}
                            options={[
                                { value: 0, label: __('Toutes les catégories', 'ufo-tools-bento') },
                                ...categories.map((cat) => ({ value: cat.id, label: cat.name })),
                            ]}
                            onChange={(value) =>
                                setAttributes({
                                    category: Number(value),
                                    [legacyCategoryAttribute(postType)]: 0,
                                })
                            }
                        />
                    )}

                    <SelectControl
                        __nextHasNoMarginBottom
                        label={__('Niveau des titres des cartes', 'ufo-tools-bento')}
                        help={__('H3 si le bloc est placé sous un titre de section (H2).', 'ufo-tools-bento')}
                        value={String(attributes.titleLevel ?? 2)}
                        options={[
                            { value: '2', label: 'H2' },
                            { value: '3', label: 'H3' },
                            { value: '4', label: 'H4' },
                        ]}
                        onChange={(value) => setAttributes({ titleLevel: Number(value) })}
                    />

                    <ToggleControl
                        __nextHasNoMarginBottom
                        label={__('Bloc placé plus bas dans la page', 'ufo-tools-bento')}
                        help={__('Les images se chargent quand le visiteur approche du bloc, sans ralentir le haut de la page.', 'ufo-tools-bento')}
                        checked={!!attributes.lazyImages}
                        onChange={(value) => setAttributes({ lazyImages: value })}
                    />

                    <SelectControl
                        __nextHasNoMarginBottom
                        label={__('Style du bouton', 'ufo-tools-bento')}
                        help={__('Bouton « Voir plus » des cartes, aux couleurs des boutons du thème.', 'ufo-tools-bento')}
                        value={attributes.buttonStyle ?? 'secondary'}
                        options={[
                            { value: 'primary', label: __('Principal', 'ufo-tools-bento') },
                            { value: 'secondary', label: __('Secondaire', 'ufo-tools-bento') },
                        ]}
                        onChange={(value) => setAttributes({ buttonStyle: value })}
                    />

                    {!isManual && (
                        <RangeControl
                            __nextHasNoMarginBottom
                            label={__('Nombre d’éléments', 'ufo-tools-bento')}
                            value={postsToShow}
                            onChange={(value) => setAttributes({ postsToShow: value })}
                            min={1}
                            max={MAX_POSTS}
                        />
                    )}
                </PanelBody>

                <PanelColorSettings
                    title={__('Couleur', 'ufo-tools-bento')}
                    disableCustomColors
                    colorSettings={[
                        {
                            label: __('Fond et dégradé des cartes', 'ufo-tools-bento'),
                            colors: backgroundColors,
                            value: currentBackground?.color,
                            clearable: false,
                            onChange: (value) => {
                                const color = backgroundColors.find((c) => c.color === value);
                                if (color) {
                                    setAttributes({ backgroundColor: color.slug });
                                }
                            },
                        },
                    ]}
                >
                    <p className="components-base-control__help">
                        {__('Seules les couleurs du thème assez contrastées avec le texte blanc sont proposées.', 'ufo-tools-bento')}
                    </p>
                </PanelColorSettings>
            </InspectorControls>

            {/* Aperçu non interactif : les liens vers les contenus ne doivent pas
                être suivis depuis l'éditeur (comme le bloc core Derniers articles) */}
            <Disabled>
                <ServerSideRender
                    block="ufo-blocks/ufo-bento"
                    attributes={attributes}
                />
            </Disabled>
        </div>
    );
}
