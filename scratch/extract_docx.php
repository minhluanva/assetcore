<?php

$docxPath = __DIR__ . '/../storage/app/Huong_dan_su_dung_AssetCore.docx';
$imgOutputDir = __DIR__ . '/../public/images/guide';

if (!file_exists($imgOutputDir)) {
    mkdir($imgOutputDir, 0755, true);
}

$zip = new ZipArchive();
if ($zip->open($docxPath) === true) {
    echo "Opened docx successfully.\n";

    // 1. Extract Images
    $imageMap = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $filename = $zip->getNameIndex($i);
        if (strpos($filename, 'word/media/') === 0) {
            $baseName = basename($filename);
            $targetPath = $imgOutputDir . '/' . $baseName;
            copy("zip://" . $docxPath . "#" . $filename, $targetPath);
            echo "Extracted image: {$baseName}\n";
        }
    }

    // 2. Read relationships for image rId mapping
    $relsXml = $zip->getFromName('word/_rels/document.xml.rels');
    $rels = [];
    if ($relsXml) {
        $relsDoc = new DOMDocument();
        $relsDoc->loadXML($relsXml);
        foreach ($relsDoc->getElementsByTagName('Relationship') as $rel) {
            $id = $rel->getAttribute('Id');
            $target = $rel->getAttribute('Target');
            $rels[$id] = basename($target);
        }
    }

    // 3. Extract text content paragraph by paragraph
    $xml = $zip->getFromName('word/document.xml');
    $doc = new DOMDocument();
    $doc->loadXML($xml);

    $xpath = new DOMXPath($doc);
    $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
    $xpath->registerNamespace('a', 'http://schemas.openxmlformats.org/drawingml/2006/main');
    $xpath->registerNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');

    $paragraphs = $xpath->query('//w:p');
    $output = [];

    foreach ($paragraphs as $p) {
        $pText = '';
        $nodes = $xpath->query('.//w:t | .//a:blip', $p);
        $pImages = [];

        foreach ($nodes as $node) {
            if ($node->nodeName === 'w:t') {
                $pText .= $node->nodeValue;
            } elseif ($node->nodeName === 'a:blip') {
                $embedId = $node->getAttribute('r:embed');
                if (isset($rels[$embedId])) {
                    $pImages[] = $rels[$embedId];
                }
            }
        }

        $pText = trim($pText);
        if ($pText !== '' || !empty($pImages)) {
            $output[] = [
                'text' => $pText,
                'images' => $pImages,
            ];
        }
    }

    file_put_contents(__DIR__ . '/guide_parsed.json', json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    echo "Successfully parsed document text and saved " . count($output) . " sections to guide_parsed.json\n";

    $zip->close();
} else {
    echo "Failed to open docx file.\n";
}
