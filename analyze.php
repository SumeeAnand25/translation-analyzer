<?php

/*
|--------------------------------------------------------------------------
| HTML TRANSLATION ANALYZER
|--------------------------------------------------------------------------
| Supports:
| - Multiple HTML files
| - Generic HTML
| - Notion HTML Export
|--------------------------------------------------------------------------
*/


/*
|--------------------------------------------------------------------------
| VALIDATION
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request.");
}

if (
    !isset($_FILES['html_files']) ||
    !is_array($_FILES['html_files']['name'])
) {
    die("No HTML files uploaded.");
}


/*
|--------------------------------------------------------------------------
| OPTIONS
|--------------------------------------------------------------------------
*/

$includeAlt =
    isset($_POST['include_alt']);

$includeTitle =
    isset($_POST['include_title']);

$includePlaceholder =
    isset($_POST['include_placeholder']);

$includeAria =
    isset($_POST['include_aria']);

$htmlType =
    $_POST['html_type'] ?? 'generic';


/*
|--------------------------------------------------------------------------
| HELPER FUNCTIONS
|--------------------------------------------------------------------------
*/


function cleanText($text)
{
    $text = html_entity_decode(
        $text,
        ENT_QUOTES | ENT_HTML5,
        'UTF-8'
    );

    $text = preg_replace(
        '/\s+/u',
        ' ',
        $text
    );

    return trim($text);
}


function countWords($text)
{
    $text = trim($text);

    if ($text === '') {
        return 0;
    }

    $words = preg_split(
        '/\s+/u',
        $text
    );

    $words = array_filter(
        $words,
        function ($word) {
            return $word !== '';
        }
    );

    return count($words);
}


function isProbablyTranslatable($text)
{
    $text = trim($text);

    if ($text === '') {
        return false;
    }

    /*
    Ignore pure numbers / punctuation
    */

    if (
        preg_match(
            '/^[\d\s.,:%+\-\/()]+$/u',
            $text
        )
    ) {
        return false;
    }

    /*
    Ignore URLs
    */

    if (
        filter_var(
            $text,
            FILTER_VALIDATE_URL
        )
    ) {
        return false;
    }

    /*
    Ignore email addresses
    */

    if (
        filter_var(
            $text,
            FILTER_VALIDATE_EMAIL
        )
    ) {
        return false;
    }

    return true;
}


function isHiddenElement($node)
{
    if (!($node instanceof DOMElement)) {
        return false;
    }

    if ($node->hasAttribute('hidden')) {
        return true;
    }

    if (
        strtolower(
            $node->getAttribute('aria-hidden')
        ) === 'true'
    ) {
        return true;
    }

    $style = strtolower(
        $node->getAttribute('style')
    );

    $style = preg_replace(
        '/\s+/',
        '',
        $style
    );

    if (
        strpos(
            $style,
            'display:none'
        ) !== false
    ) {
        return true;
    }

    if (
        strpos(
            $style,
            'visibility:hidden'
        ) !== false
    ) {
        return true;
    }

    return false;
}


function hasHiddenParent($node)
{
    $parent =
        $node->parentNode;

    while (
        $parent instanceof DOMElement
    ) {

        if (
            isHiddenElement($parent)
        ) {
            return true;
        }

        $parent =
            $parent->parentNode;
    }

    return false;
}


/*
|--------------------------------------------------------------------------
| NEW:
| Check whether an element is inside an ignored Notion property row
|--------------------------------------------------------------------------
*/

function hasIgnoredParent($node)
{
    $parent =
        $node->parentNode;

    while (
        $parent instanceof DOMElement
    ) {

        if (
            $parent->hasAttribute(
                'data-translation-ignore'
            )
        ) {
            return true;
        }

        $parent =
            $parent->parentNode;
    }

    return false;
}


function addTranslationUnit(
    &$array,
    $type,
    $element,
    $text
)
{
    $text =
        cleanText($text);

    if (
        !isProbablyTranslatable($text)
    ) {
        return;
    }

    $array[] = [

        'type' =>
            $type,

        'element' =>
            strtoupper($element),

        'text' =>
            $text

    ];
}


/*
|--------------------------------------------------------------------------
| ANALYZE ONE HTML FILE
|--------------------------------------------------------------------------
*/

function analyzeHtml(
    $html,
    $includeAlt,
    $includeTitle,
    $includePlaceholder,
    $includeAria,
    $htmlType
)
{

    /*
    ----------------------------------------------------------------------
    LOAD HTML
    ----------------------------------------------------------------------
    */

    libxml_use_internal_errors(true);

    $dom =
        new DOMDocument();

    $dom->loadHTML(
        '<?xml encoding="UTF-8">' . $html,
        LIBXML_NOERROR |
        LIBXML_NOWARNING
    );

    libxml_clear_errors();

    $xpath =
        new DOMXPath($dom);


    /*
    ----------------------------------------------------------------------
    REMOVE TECHNICAL ELEMENTS
    ----------------------------------------------------------------------
    */

    $removeTags = [

        'script',
        'style',
        'noscript',
        'template',
        'svg',
        'canvas'

    ];

    foreach (
        $removeTags
        as $tag
    ) {

        $nodes =
            $dom->getElementsByTagName(
                $tag
            );

        $nodesToRemove = [];

        foreach (
            $nodes
            as $node
        ) {
            $nodesToRemove[] =
                $node;
        }

        foreach (
            $nodesToRemove
            as $node
        ) {

            if (
                $node->parentNode
            ) {

                $node
                    ->parentNode
                    ->removeChild($node);
            }
        }
    }


    /*
    ----------------------------------------------------------------------
    RESULT STORAGE
    ----------------------------------------------------------------------
    */

    $translatableTexts = [];


    /*
    ======================================================================
    NOTION MODE
    ======================================================================
    */

    if ($htmlType === 'notion') {


        /*
        --------------------------------------------------------------
        PAGE TITLE
        --------------------------------------------------------------
        */

        $pageTitles =
            $xpath->query(
                '//h1[contains(
                    concat(
                        " ",
                        normalize-space(@class),
                        " "
                    ),
                    " page-title "
                )]'
            );

        foreach (
            $pageTitles
            as $node
        ) {

            if (
                isHiddenElement($node) ||
                hasHiddenParent($node)
            ) {
                continue;
            }

            addTranslationUnit(
                $translatableTexts,
                'Page Title',
                'h1',
                $node->textContent
            );

            $node->setAttribute(
                'data-translation-processed',
                'true'
            );
        }


        /*
        --------------------------------------------------------------
        PAGE DESCRIPTION
        --------------------------------------------------------------
        */

        $pageDescriptions =
            $xpath->query(
                '//*[contains(
                    concat(
                        " ",
                        normalize-space(@class),
                        " "
                    ),
                    " page-description "
                )]'
            );

        foreach (
            $pageDescriptions
            as $node
        ) {

            if (
                isHiddenElement($node) ||
                hasHiddenParent($node)
            ) {
                continue;
            }

            addTranslationUnit(
                $translatableTexts,
                'Page Description',
                'p',
                $node->textContent
            );

            $node->setAttribute(
                'data-translation-processed',
                'true'
            );
        }


        /*
        --------------------------------------------------------------
        NOTION PROPERTY ROWS
        --------------------------------------------------------------
        */

        $propertyRows =
            $xpath->query(
                '//*[contains(
                    @class,
                    "property-row-"
                )]'
            );


        foreach (
            $propertyRows
            as $row
        ) {

            if (
                !($row instanceof DOMElement)
            ) {
                continue;
            }


            $rowClass =
                strtolower(
                    $row->getAttribute(
                        'class'
                    )
                );


            /*
            ----------------------------------------------------------
            GET VALUE CELL
            ----------------------------------------------------------
            */

            $valueNodes =
                $xpath->query(
                    './td',
                    $row
                );


            /*
            Mark the row as ignored FIRST.

            This is important because the generic parser
            later checks whether an element has an ignored
            ancestor.
            */

            $row->setAttribute(
                'data-translation-ignore',
                'true'
            );


            if (
                $valueNodes->length === 0
            ) {
                continue;
            }


            $valueElement =
                $valueNodes->item(0);


            /*
            ----------------------------------------------------------
            CHECKBOX
            ----------------------------------------------------------
            */

            if (
                strpos(
                    $rowClass,
                    'property-row-checkbox'
                ) !== false
            ) {
                continue;
            }


            /*
            ----------------------------------------------------------
            SELECT
            ----------------------------------------------------------
            |
            | Examples:
            |
            | Article Type → Savings Tool
            | Category → Saving
            |
            | These are metadata.
            |
            ----------------------------------------------------------
            */

            if (
                strpos(
                    $rowClass,
                    'property-row-select'
                ) !== false
            ) {
                continue;
            }


            /*
            ----------------------------------------------------------
            LINKS
            ----------------------------------------------------------
            */

            $links =
                $xpath->query(
                    './/a',
                    $valueElement
                );


            foreach (
                $links
                as $link
            ) {

                $linkText =
                    cleanText(
                        $link->textContent
                    );


                if (
                    isProbablyTranslatable(
                        $linkText
                    )
                ) {

                    addTranslationUnit(
                        $translatableTexts,
                        'Link',
                        'a',
                        $linkText
                    );
                }


                $link->setAttribute(
                    'data-translation-processed',
                    'true'
                );
            }


            /*
            ----------------------------------------------------------
            TEXT PROPERTY
            ----------------------------------------------------------
            */

            if (
                strpos(
                    $rowClass,
                    'property-row-text'
                ) !== false
            ) {

                $text =
                    cleanText(
                        $valueElement->textContent
                    );


                /*
                Remove link text because it has
                already been counted separately.
                */

                if (
                    $links->length > 0
                ) {

                    foreach (
                        $links
                        as $link
                    ) {

                        $linkText =
                            cleanText(
                                $link->textContent
                            );


                        if (
                            $linkText !== ''
                        ) {

                            $text =
                                str_replace(
                                    $linkText,
                                    '',
                                    $text
                                );
                        }
                    }


                    $text =
                        cleanText($text);
                }


                if (
                    isProbablyTranslatable(
                        $text
                    )
                ) {

                    addTranslationUnit(
                        $translatableTexts,
                        'Property Value',
                        'td',
                        $text
                    );
                }
            }
        }
    }


    /*
    ======================================================================
    GENERIC HTML EXTRACTION
    ======================================================================
    */

    $translationUnitTags = [

        'h1',
        'h2',
        'h3',
        'h4',
        'h5',
        'h6',

        'p',

        'li',

        'td',
        'th',

        'button',

        'label',

        'option',

        'textarea',

        'figcaption',

        'caption',

        'summary',

        'blockquote'

    ];


    $allElements =
        $xpath->query(
            '//body//*'
        );


    foreach (
        $allElements
        as $element
    ) {

        if (
            !($element instanceof DOMElement)
        ) {
            continue;
        }


        /*
        IMPORTANT:
        Ignore the element if ITSELF or ANY PARENT
        belongs to an ignored Notion property row.
        */

        if (
            $element->hasAttribute(
                'data-translation-ignore'
            ) ||
            hasIgnoredParent($element)
        ) {
            continue;
        }


        /*
        Skip already processed elements
        */

        if (
            $element->hasAttribute(
                'data-translation-processed'
            )
        ) {
            continue;
        }


        $tagName =
            strtolower(
                $element->tagName
            );


        if (
            !in_array(
                $tagName,
                $translationUnitTags,
                true
            )
        ) {
            continue;
        }


        /*
        Hidden content
        */

        if (
            isHiddenElement($element) ||
            hasHiddenParent($element)
        ) {
            continue;
        }


        /*
        Don't count nested translation units
        */

        $parent =
            $element->parentNode;


        $insideTranslationUnit =
            false;


        while (
            $parent instanceof DOMElement
        ) {

            $parentTag =
                strtolower(
                    $parent->tagName
                );


            if (
                in_array(
                    $parentTag,
                    $translationUnitTags,
                    true
                )
            ) {

                $insideTranslationUnit =
                    true;

                break;
            }


            $parent =
                $parent->parentNode;
        }


        if (
            $insideTranslationUnit
        ) {
            continue;
        }


        $text =
            cleanText(
                $element->textContent
            );


        if (
            !isProbablyTranslatable($text)
        ) {
            continue;
        }


        addTranslationUnit(
            $translatableTexts,
            'Text',
            $tagName,
            $text
        );
    }


    /*
    ======================================================================
    STANDALONE INLINE ELEMENTS
    ======================================================================
    */

    $inlineTags = [

        'span',
        'a',
        'strong',
        'em',
        'b',
        'i',
        'small',
        'mark'

    ];


    foreach (
        $allElements
        as $element
    ) {

        if (
            !($element instanceof DOMElement)
        ) {
            continue;
        }


        /*
        Ignore Notion property content
        */

        if (
            $element->hasAttribute(
                'data-translation-ignore'
            ) ||
            hasIgnoredParent($element)
        ) {
            continue;
        }


        if (
            $element->hasAttribute(
                'data-translation-processed'
            )
        ) {
            continue;
        }


        $tagName =
            strtolower(
                $element->tagName
            );


        if (
            !in_array(
                $tagName,
                $inlineTags,
                true
            )
        ) {
            continue;
        }


        if (
            isHiddenElement($element) ||
            hasHiddenParent($element)
        ) {
            continue;
        }


        /*
        Don't count inline elements inside
        translation units.
        */

        $parent =
            $element->parentNode;


        $insideTranslationUnit =
            false;


        while (
            $parent instanceof DOMElement
        ) {

            $parentTag =
                strtolower(
                    $parent->tagName
                );


            if (
                in_array(
                    $parentTag,
                    $translationUnitTags,
                    true
                )
            ) {

                $insideTranslationUnit =
                    true;

                break;
            }


            $parent =
                $parent->parentNode;
        }


        if (
            $insideTranslationUnit
        ) {
            continue;
        }


        $text =
            cleanText(
                $element->textContent
            );


        if (
            !isProbablyTranslatable($text)
        ) {
            continue;
        }


        addTranslationUnit(
            $translatableTexts,
            'Text',
            $tagName,
            $text
        );
    }


    /*
    ======================================================================
    ALT
    ======================================================================
    */

    if ($includeAlt) {

        $nodes =
            $xpath->query(
                '//*[@alt]'
            );


        foreach (
            $nodes
            as $node
        ) {

            if (
                isHiddenElement($node) ||
                hasHiddenParent($node) ||
                hasIgnoredParent($node)
            ) {
                continue;
            }


            $text =
                cleanText(
                    $node->getAttribute(
                        'alt'
                    )
                );


            if (
                !isProbablyTranslatable(
                    $text
                )
            ) {
                continue;
            }


            addTranslationUnit(
                $translatableTexts,
                'ALT',
                $node->nodeName,
                $text
            );
        }
    }


    /*
    ======================================================================
    TITLE
    ======================================================================
    */

    if ($includeTitle) {

        $nodes =
            $xpath->query(
                '//*[@title]'
            );


        foreach (
            $nodes
            as $node
        ) {

            if (
                isHiddenElement($node) ||
                hasHiddenParent($node) ||
                hasIgnoredParent($node)
            ) {
                continue;
            }


            $text =
                cleanText(
                    $node->getAttribute(
                        'title'
                    )
                );


            if (
                !isProbablyTranslatable(
                    $text
                )
            ) {
                continue;
            }


            addTranslationUnit(
                $translatableTexts,
                'Title',
                $node->nodeName,
                $text
            );
        }
    }


    /*
    ======================================================================
    PLACEHOLDER
    ======================================================================
    */

    if ($includePlaceholder) {

        $nodes =
            $xpath->query(
                '//*[@placeholder]'
            );


        foreach (
            $nodes
            as $node
        ) {

            if (
                isHiddenElement($node) ||
                hasHiddenParent($node) ||
                hasIgnoredParent($node)
            ) {
                continue;
            }


            $text =
                cleanText(
                    $node->getAttribute(
                        'placeholder'
                    )
                );


            if (
                !isProbablyTranslatable(
                    $text
                )
            ) {
                continue;
            }


            addTranslationUnit(
                $translatableTexts,
                'Placeholder',
                $node->nodeName,
                $text
            );
        }
    }


    /*
    ======================================================================
    ARIA LABEL
    ======================================================================
    */

    if ($includeAria) {

        $nodes =
            $xpath->query(
                '//*[@aria-label]'
            );


        foreach (
            $nodes
            as $node
        ) {

            if (
                isHiddenElement($node) ||
                hasHiddenParent($node) ||
                hasIgnoredParent($node)
            ) {
                continue;
            }


            $text =
                cleanText(
                    $node->getAttribute(
                        'aria-label'
                    )
                );


            if (
                !isProbablyTranslatable(
                    $text
                )
            ) {
                continue;
            }


            addTranslationUnit(
                $translatableTexts,
                'ARIA Label',
                $node->nodeName,
                $text
            );
        }
    }


    /*
    ======================================================================
    CALCULATE METRICS
    ======================================================================
    */

    $totalBlocks = 0;

    $totalWords = 0;

    $totalCharacters = 0;

    $totalCharactersNoSpaces = 0;


    foreach (
        $translatableTexts
        as $key => $item
    ) {

        $text =
            $item['text'];


        $words =
            countWords($text);


        $characters =
            mb_strlen(
                $text,
                'UTF-8'
            );


        $charactersNoSpaces =
            mb_strlen(
                preg_replace(
                    '/\s+/u',
                    '',
                    $text
                ),
                'UTF-8'
            );


        $translatableTexts[$key]['words'] =
            $words;


        $translatableTexts[$key]['characters'] =
            $characters;


        $translatableTexts[$key]['characters_no_spaces'] =
            $charactersNoSpaces;


        $totalBlocks++;

        $totalWords +=
            $words;

        $totalCharacters +=
            $characters;

        $totalCharactersNoSpaces +=
            $charactersNoSpaces;
    }


    return [

        'texts' =>
            $translatableTexts,

        'blocks' =>
            $totalBlocks,

        'words' =>
            $totalWords,

        'characters' =>
            $totalCharacters,

        'characters_no_spaces' =>
            $totalCharactersNoSpaces

    ];
}


/*
|--------------------------------------------------------------------------
| PROCESS MULTIPLE FILES
|--------------------------------------------------------------------------
*/

$fileResults = [];

$totalFiles = 0;

$grandBlocks = 0;

$grandWords = 0;

$grandCharacters = 0;

$grandCharactersNoSpaces = 0;


$fileCount =
    count(
        $_FILES['html_files']['name']
    );


for (
    $i = 0;
    $i < $fileCount;
    $i++
) {

    if (
        $_FILES['html_files']['error'][$i]
        !== UPLOAD_ERR_OK
    ) {
        continue;
    }


    $filename =
        $_FILES['html_files']['name'][$i];


    $extension =
        strtolower(
            pathinfo(
                $filename,
                PATHINFO_EXTENSION
            )
        );


    if (
        !in_array(
            $extension,
            ['html', 'htm'],
            true
        )
    ) {
        continue;
    }


    $tmpName =
        $_FILES['html_files']['tmp_name'][$i];


    $html =
        file_get_contents(
            $tmpName
        );


    if (
        $html === false
    ) {
        continue;
    }


    $result =
        analyzeHtml(
            $html,
            $includeAlt,
            $includeTitle,
            $includePlaceholder,
            $includeAria,
            $htmlType
        );


    $fileResults[] = [

        'filename' =>
            $filename,

        'blocks' =>
            $result['blocks'],

        'words' =>
            $result['words'],

        'characters' =>
            $result['characters'],

        'characters_no_spaces' =>
            $result['characters_no_spaces'],

        'texts' =>
            $result['texts']

    ];


    $totalFiles++;

    $grandBlocks +=
        $result['blocks'];

    $grandWords +=
        $result['words'];

    $grandCharacters +=
        $result['characters'];

    $grandCharactersNoSpaces +=
        $result['characters_no_spaces'];
}


if (
    $totalFiles === 0
) {

    die(
        "No valid HTML files were uploaded."
    );

}

?>


<!DOCTYPE html>

<html lang="en">


<head>

<meta charset="UTF-8">


<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>


<title>
HTML Translation Analysis
</title>


<link
    rel="stylesheet"
    href="style.css"
>


<style>

.results {

    width: 1150px;

    max-width: 94%;

    margin: 50px auto;

}


.header {

    margin-bottom: 30px;

}


.header h1 {

    margin-bottom: 5px;

}


.subtitle {

    color: #666;

}


.stats {

    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 15px;

    margin-bottom: 30px;

}


.stat-card {

    background: white;

    padding: 22px;

    border-radius: 10px;

    box-shadow:
        0 3px 15px
        rgba(0,0,0,0.07);

}


.stat-card .number {

    font-size: 28px;

    font-weight: bold;

    margin-bottom: 5px;

}


.stat-card .label {

    color: #777;

    font-size: 14px;

}


.file-summary {

    background: white;

    border-radius: 10px;

    box-shadow:
        0 3px 15px
        rgba(0,0,0,0.07);

    overflow: hidden;

    margin-bottom: 30px;

}


.file-summary-header {

    padding: 18px 20px;

    border-bottom:
        1px solid #eee;

    font-weight: bold;

}


table {

    width: 100%;

    border-collapse: collapse;

}


th,
td {

    padding: 12px 15px;

    text-align: left;

    border-bottom:
        1px solid #eee;

}


th {

    background: #f8f9fa;

}


.number-cell {

    text-align: right;

}


.filename {

    font-weight: 500;

}


.file-result {

    background: white;

    border-radius: 10px;

    box-shadow:
        0 3px 15px
        rgba(0,0,0,0.07);

    overflow: hidden;

    margin-bottom: 30px;

}


.file-result-header {

    padding: 18px 20px;

    border-bottom:
        1px solid #eee;

}


.file-result-header h2 {

    margin: 0 0 5px 0;

    font-size: 19px;

}


.file-stats {

    color: #777;

    font-size: 13px;

}


.type {

    color: #1677ff;

    font-weight: bold;

    font-size: 13px;

}


.element {

    color: #777;

    font-family: monospace;

    font-size: 13px;

}


.text-cell {

    max-width: 500px;

}


.back {

    display: inline-block;

    margin-top: 5px;

    text-decoration: none;

    color: #1677ff;

}


@media (
    max-width: 800px
) {

    .stats {

        grid-template-columns:
            repeat(2, 1fr);

    }

}

</style>

</head>


<body>


<div class="results">


<div class="header">


<h1>
HTML Translation Analysis
</h1>


<div class="subtitle">

<?= number_format(
    $totalFiles
) ?>

HTML files analyzed

&nbsp; • &nbsp;

<?= htmlspecialchars(
    ucfirst($htmlType)
) ?>

mode

</div>


</div>


<div class="stats">


<div class="stat-card">

<div class="number">

<?= number_format(
    $totalFiles
) ?>

</div>

<div class="label">
Files
</div>

</div>


<div class="stat-card">

<div class="number">

<?= number_format(
    $grandBlocks
) ?>

</div>

<div class="label">
Translation Units
</div>

</div>


<div class="stat-card">

<div class="number">

<?= number_format(
    $grandWords
) ?>

</div>

<div class="label">
Words
</div>

</div>


<div class="stat-card">

<div class="number">

<?= number_format(
    $grandCharacters
) ?>

</div>

<div class="label">
Characters
</div>

</div>


</div>


<div class="file-summary">


<div class="file-summary-header">

File Summary

</div>


<table>


<thead>

<tr>

<th>
File
</th>

<th class="number-cell">
Units
</th>

<th class="number-cell">
Words
</th>

<th class="number-cell">
Characters
</th>

<th class="number-cell">
No Spaces
</th>

</tr>

</thead>


<tbody>


<?php foreach (
    $fileResults
    as $result
): ?>


<tr>

<td class="filename">

<?= htmlspecialchars(
    $result['filename']
) ?>

</td>


<td class="number-cell">

<?= number_format(
    $result['blocks']
) ?>

</td>


<td class="number-cell">

<?= number_format(
    $result['words']
) ?>

</td>


<td class="number-cell">

<?= number_format(
    $result['characters']
) ?>

</td>


<td class="number-cell">

<?= number_format(
    $result['characters_no_spaces']
) ?>

</td>

</tr>


<?php endforeach; ?>


</tbody>

</table>

</div>


<?php foreach (
    $fileResults
    as $result
): ?>


<div class="file-result">


<div class="file-result-header">


<h2>

<?= htmlspecialchars(
    $result['filename']
) ?>

</h2>


<div class="file-stats">

<?= number_format(
    $result['blocks']
) ?>

translation units

&nbsp; • &nbsp;

<?= number_format(
    $result['words']
) ?>

words

&nbsp; • &nbsp;

<?= number_format(
    $result['characters']
) ?>

characters

</div>


</div>


<table>


<thead>

<tr>

<th style="width:50px;">
#
</th>

<th style="width:120px;">
Type
</th>

<th style="width:100px;">
Element
</th>

<th>
Text
</th>

<th style="width:70px;">
Words
</th>

<th style="width:100px;">
Characters
</th>

<th style="width:120px;">
No Spaces
</th>

</tr>

</thead>


<tbody>


<?php foreach (
    $result['texts']
    as $index => $item
): ?>


<tr>

<td>

<?= $index + 1 ?>

</td>


<td>

<span class="type">

<?= htmlspecialchars(
    $item['type']
) ?>

</span>

</td>


<td>

<span class="element">

&lt;<?= htmlspecialchars(
    strtolower(
        $item['element']
    )
) ?>&gt;

</span>

</td>


<td class="text-cell">

<?= htmlspecialchars(
    $item['text']
) ?>

</td>


<td class="number-cell">

<?= number_format(
    $item['words']
) ?>

</td>


<td class="number-cell">

<?= number_format(
    $item['characters']
) ?>

</td>


<td class="number-cell">

<?= number_format(
    $item['characters_no_spaces']
) ?>

</td>

</tr>


<?php endforeach; ?>


</tbody>


</table>


</div>


<?php endforeach; ?>


<a
    href="index.php"
    class="back"
>

← Analyze more HTML files

</a>


</div>


</body>

</html>