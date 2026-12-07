<?php

namespace App\Cms;

/**
 * Registry of blog-post section types. Adding a type = one entry here + a public
 * partial at resources/views/blog/sections/{type}.blade.php. The admin form is
 * generated from the field definitions (same renderer as the page builder).
 *
 * 'toc' => true means the section's heading is listed in "On this page".
 * Field types: text, textarea, richtext, code, url, image, select, repeater.
 */
class BlogSectionTypes extends SectionTypes
{
    public static function all(): array
    {
        $heading = ['type' => 'text', 'label' => 'Heading'];
        $nav = ['type' => 'text', 'label' => 'Short label for "On this page" (optional, defaults to the heading)'];
        $intro = ['type' => 'textarea', 'label' => 'Intro text (blank line = new paragraph; <strong>, <em>, <a> allowed)'];
        $top = ['heading' => $heading, 'nav_label' => $nav];

        return [
            'rich_text' => [
                'label' => 'Text (visual editor)',
                'icon' => 'mdi-format-text',
                'toc' => true,
                'fields' => $top + [
                    'body' => ['type' => 'richtext', 'label' => 'Body'],
                ],
            ],
            'key_takeaways' => [
                'label' => 'Key takeaways box',
                'icon' => 'mdi-lightbulb-on-outline',
                'toc' => false,
                'fields' => [
                    'heading' => ['type' => 'text', 'label' => 'Heading (default "Key takeaways")'],
                    'items' => ['type' => 'textarea', 'label' => 'Points (one per line)'],
                ],
            ],
            'comparison' => [
                'label' => 'Comparison (weak → strong)',
                'icon' => 'mdi-swap-horizontal',
                'toc' => true,
                'fields' => $top + [
                    'intro' => $intro,
                    'left_label' => ['type' => 'text', 'label' => 'Left label (e.g. Vague)'],
                    'left_text' => ['type' => 'textarea', 'label' => 'Left text'],
                    'right_label' => ['type' => 'text', 'label' => 'Right label (e.g. Sharp)'],
                    'right_text' => ['type' => 'textarea', 'label' => 'Right text'],
                ],
            ],
            'numbered_cards' => [
                'label' => 'Numbered cards (01, 02, 03)',
                'icon' => 'mdi-numeric',
                'toc' => true,
                'fields' => $top + [
                    'intro' => $intro,
                    'items' => ['type' => 'repeater', 'label' => 'Cards', 'fields' => [
                        'title' => ['type' => 'text', 'label' => 'Title'],
                        'text' => ['type' => 'textarea', 'label' => 'Text'],
                    ]],
                ],
            ],
            'grouped_list' => [
                'label' => 'Grouped list cards (e.g. example questions)',
                'icon' => 'mdi-view-grid-outline',
                'toc' => true,
                'fields' => $top + [
                    'intro' => $intro,
                    'groups' => ['type' => 'repeater', 'label' => 'Groups', 'fields' => [
                        'icon' => ['type' => 'text', 'label' => 'Emoji / icon'],
                        'title' => ['type' => 'text', 'label' => 'Group title'],
                        'items' => ['type' => 'textarea', 'label' => 'Items (one per line)'],
                    ]],
                    'numbering' => ['type' => 'select', 'label' => 'Numbering', 'options' => [
                        'continuous' => 'Continue across groups (1, 2, 3 … 12)',
                        'restart' => 'Restart in each group',
                    ]],
                    'tip' => ['type' => 'textarea', 'label' => 'Tip under the cards (optional)'],
                ],
            ],
            'diagram' => [
                'label' => 'Diagram (many problems → one root)',
                'icon' => 'mdi-sitemap-outline',
                'toc' => true,
                'fields' => $top + [
                    'intro' => $intro,
                    'problems' => ['type' => 'textarea', 'label' => 'Surface items (one per line)'],
                    'root' => ['type' => 'text', 'label' => 'Root label (e.g. ROOT CAUSE)'],
                    'outro' => ['type' => 'textarea', 'label' => 'Text under the diagram'],
                ],
            ],
            'dos_donts' => [
                'label' => 'Two columns (✓ yes / ✕ no)',
                'icon' => 'mdi-check-decagram-outline',
                'toc' => true,
                'fields' => $top + [
                    'intro' => $intro,
                    'yes_title' => ['type' => 'text', 'label' => '✓ column title'],
                    'yes_items' => ['type' => 'textarea', 'label' => '✓ items (one per line)'],
                    'no_title' => ['type' => 'text', 'label' => '✕ column title'],
                    'no_items' => ['type' => 'textarea', 'label' => '✕ items (one per line)'],
                ],
            ],
            'steps' => [
                'label' => 'Process steps',
                'icon' => 'mdi-stairs',
                'toc' => true,
                'fields' => $top + [
                    'intro' => $intro,
                    'items' => ['type' => 'repeater', 'label' => 'Steps', 'fields' => [
                        'title' => ['type' => 'text', 'label' => 'Title'],
                        'text' => ['type' => 'textarea', 'label' => 'Text'],
                    ]],
                ],
            ],
            'table' => [
                'label' => 'Comparison table',
                'icon' => 'mdi-table',
                'toc' => true,
                'fields' => $top + [
                    'intro' => $intro,
                    'caption' => ['type' => 'text', 'label' => 'Table caption'],
                    'columns' => ['type' => 'text', 'label' => 'Column titles, separated by |'],
                    'rows' => ['type' => 'textarea', 'label' => 'Rows: one per line, cells separated by | (first cell is the row title)'],
                ],
            ],
            'callout' => [
                'label' => 'Tip / callout',
                'icon' => 'mdi-information-outline',
                'toc' => false,
                'fields' => [
                    'icon' => ['type' => 'text', 'label' => 'Emoji / icon (default 💡)'],
                    'text' => ['type' => 'textarea', 'label' => 'Text'],
                ],
            ],
            'image' => [
                'label' => 'Image',
                'icon' => 'mdi-image',
                'toc' => false,
                'fields' => [
                    'image' => ['type' => 'image', 'label' => 'Image'],
                    'alt' => ['type' => 'text', 'label' => 'Alt text (describe the image)'],
                    'caption' => ['type' => 'text', 'label' => 'Caption'],
                ],
            ],
            'video' => [
                'label' => 'Video (YouTube / Vimeo)',
                'icon' => 'mdi-youtube',
                'toc' => true,
                'fields' => $top + [
                    'url' => ['type' => 'url', 'label' => 'YouTube or Vimeo link'],
                    'caption' => ['type' => 'text', 'label' => 'Caption'],
                ],
            ],
            'author_box' => [
                'label' => 'About the author box',
                'icon' => 'mdi-account-star-outline',
                'toc' => true,
                'fields' => [
                    'heading' => ['type' => 'text', 'label' => 'Heading (default "About {author}")'],
                    'nav_label' => $nav,
                    'text' => ['type' => 'textarea', 'label' => 'Text (default: the author\'s bio)'],
                    'stats' => ['type' => 'repeater', 'label' => 'Highlight numbers', 'fields' => [
                        'value' => ['type' => 'text', 'label' => 'Number (e.g. 12+)'],
                        'label' => ['type' => 'text', 'label' => 'Label'],
                    ]],
                    'note' => ['type' => 'textarea', 'label' => 'Small print'],
                ],
            ],
            'faq' => [
                'label' => 'FAQ',
                'icon' => 'mdi-help-circle-outline',
                'toc' => true,
                'fields' => $top + [
                    'items' => ['type' => 'repeater', 'label' => 'Questions', 'fields' => [
                        'question' => ['type' => 'text', 'label' => 'Question'],
                        'answer' => ['type' => 'textarea', 'label' => 'Answer'],
                    ]],
                ],
            ],
            'link_cards' => [
                'label' => 'Link cards (related reading)',
                'icon' => 'mdi-link-variant',
                'toc' => false,
                'fields' => [
                    'heading' => $heading,
                    'items' => ['type' => 'repeater', 'label' => 'Cards', 'fields' => [
                        'title' => ['type' => 'text', 'label' => 'Title'],
                        'text' => ['type' => 'text', 'label' => 'Short description'],
                        'url' => ['type' => 'text', 'label' => 'URL'],
                    ]],
                ],
            ],
            'cta' => [
                'label' => 'Call to action',
                'icon' => 'mdi-bullhorn-outline',
                'toc' => false,
                'fields' => [
                    'heading' => $heading,
                    'text' => ['type' => 'textarea', 'label' => 'Text'],
                    'buttons' => ['type' => 'repeater', 'label' => 'Buttons', 'fields' => [
                        'label' => ['type' => 'text', 'label' => 'Label'],
                        'url' => ['type' => 'text', 'label' => 'URL (https://…, tel:…, https://wa.me/…)'],
                        'style' => ['type' => 'select', 'label' => 'Style', 'options' => [
                            'gold' => 'Gold', 'whatsapp' => 'WhatsApp green', 'outline' => 'Outline',
                        ]],
                    ]],
                    'disclaimer' => ['type' => 'textarea', 'label' => 'Disclaimer (optional)'],
                ],
            ],
            'html' => [
                'label' => 'Raw HTML / CSS / JS',
                'icon' => 'mdi-code-tags',
                'toc' => false,
                'fields' => [
                    'html' => ['type' => 'code', 'label' => 'HTML (rendered as-is: style and script tags allowed)'],
                ],
            ],
        ];
    }
}
