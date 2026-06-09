param(
    [Parameter(Mandatory = $true)]
    [string]$SourceMarkdown,

    [Parameter(Mandatory = $true)]
    [string]$OutputDocx
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

function Escape-XmlText {
    param([string]$Text)

    if ($null -eq $Text) {
        return ''
    }

    $escaped = $Text.Replace('&', '&amp;').Replace('<', '&lt;').Replace('>', '&gt;')
    return $escaped
}

function New-ParagraphXml {
    param(
        [string]$Text,
        [ValidateSet('normal', 'heading1', 'heading2', 'heading3', 'code')]
        [string]$Kind = 'normal'
    )

    $escapedText = Escape-XmlText $Text

    if ($escapedText -eq '') {
        return '<w:p/>'
    }

    switch ($Kind) {
        'heading1' {
            return "<w:p><w:r><w:rPr><w:b/><w:sz w:val=`"32`"/></w:rPr><w:t xml:space=`"preserve`">$escapedText</w:t></w:r></w:p>"
        }
        'heading2' {
            return "<w:p><w:r><w:rPr><w:b/><w:sz w:val=`"28`"/></w:rPr><w:t xml:space=`"preserve`">$escapedText</w:t></w:r></w:p>"
        }
        'heading3' {
            return "<w:p><w:r><w:rPr><w:b/><w:sz w:val=`"24`"/></w:rPr><w:t xml:space=`"preserve`">$escapedText</w:t></w:r></w:p>"
        }
        'code' {
            return "<w:p><w:r><w:rPr><w:rFonts w:ascii=`"Consolas`" w:hAnsi=`"Consolas`"/><w:sz w:val=`"20`"/></w:rPr><w:t xml:space=`"preserve`">$escapedText</w:t></w:r></w:p>"
        }
        default {
            return "<w:p><w:r><w:t xml:space=`"preserve`">$escapedText</w:t></w:r></w:p>"
        }
    }
}

$sourcePath = (Resolve-Path $SourceMarkdown).Path
$outputPath = [System.IO.Path]::GetFullPath($OutputDocx)
$tempRoot = Join-Path ([System.IO.Path]::GetTempPath()) ("docxgen-" + [System.Guid]::NewGuid().ToString('N'))

New-Item -ItemType Directory -Path $tempRoot | Out-Null
New-Item -ItemType Directory -Path (Join-Path $tempRoot '_rels') | Out-Null
New-Item -ItemType Directory -Path (Join-Path $tempRoot 'word') | Out-Null

$lines = Get-Content -LiteralPath $sourcePath
$paragraphs = New-Object System.Collections.Generic.List[string]
$inCodeBlock = $false

foreach ($line in $lines) {
    if ($line -match '^\s*```') {
        $inCodeBlock = -not $inCodeBlock
        continue
    }

    if ($inCodeBlock) {
        $paragraphs.Add((New-ParagraphXml -Text $line -Kind 'code'))
        continue
    }

    if ($line -match '^# (.+)$') {
        $paragraphs.Add((New-ParagraphXml -Text $Matches[1] -Kind 'heading1'))
        continue
    }

    if ($line -match '^## (.+)$') {
        $paragraphs.Add((New-ParagraphXml -Text $Matches[1] -Kind 'heading2'))
        continue
    }

    if ($line -match '^### (.+)$') {
        $paragraphs.Add((New-ParagraphXml -Text $Matches[1] -Kind 'heading3'))
        continue
    }

    if ($line -match '^\|') {
        $paragraphs.Add((New-ParagraphXml -Text $line -Kind 'code'))
        continue
    }

    if ($line -match '^\s*[-*] (.+)$') {
        $paragraphs.Add((New-ParagraphXml -Text ("• " + $Matches[1]) -Kind 'normal'))
        continue
    }

    if ($line -match '^\s*\d+\. (.+)$') {
        $paragraphs.Add((New-ParagraphXml -Text $line.Trim() -Kind 'normal'))
        continue
    }

    $plainLine = $line.Replace('`', '')
    $paragraphs.Add((New-ParagraphXml -Text $plainLine -Kind 'normal'))
}

$documentXml = @"
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:wpc="http://schemas.microsoft.com/office/word/2010/wordprocessingCanvas"
    xmlns:mc="http://schemas.openxmlformats.org/markup-compatibility/2006"
    xmlns:o="urn:schemas-microsoft-com:office:office"
    xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"
    xmlns:m="http://schemas.openxmlformats.org/officeDocument/2006/math"
    xmlns:v="urn:schemas-microsoft-com:vml"
    xmlns:wp14="http://schemas.microsoft.com/office/word/2010/wordprocessingDrawing"
    xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing"
    xmlns:w10="urn:schemas-microsoft-com:office:word"
    xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"
    xmlns:w14="http://schemas.microsoft.com/office/word/2010/wordml"
    xmlns:wpg="http://schemas.microsoft.com/office/word/2010/wordprocessingGroup"
    xmlns:wpi="http://schemas.microsoft.com/office/word/2010/wordprocessingInk"
    xmlns:wne="http://schemas.microsoft.com/office/word/2006/wordml"
    xmlns:wps="http://schemas.microsoft.com/office/word/2010/wordprocessingShape"
    mc:Ignorable="w14 wp14">
  <w:body>
    $($paragraphs -join "`r`n    ")
    <w:sectPr>
      <w:pgSz w:w="12240" w:h="15840"/>
      <w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440" w:header="708" w:footer="708" w:gutter="0"/>
    </w:sectPr>
  </w:body>
</w:document>
"@

$contentTypesXml = @"
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
</Types>
"@

$relsXml = @"
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
</Relationships>
"@

Set-Content -LiteralPath (Join-Path $tempRoot '[Content_Types].xml') -Value $contentTypesXml -Encoding UTF8
Set-Content -LiteralPath (Join-Path $tempRoot '_rels\.rels') -Value $relsXml -Encoding UTF8
Set-Content -LiteralPath (Join-Path $tempRoot 'word\document.xml') -Value $documentXml -Encoding UTF8

if (Test-Path -LiteralPath $outputPath) {
    Remove-Item -LiteralPath $outputPath -Force
}

$zipPath = [System.IO.Path]::ChangeExtension($outputPath, '.zip')
if (Test-Path -LiteralPath $zipPath) {
    Remove-Item -LiteralPath $zipPath -Force
}

Compress-Archive -Path (Join-Path $tempRoot '*') -DestinationPath $zipPath -Force
Move-Item -LiteralPath $zipPath -Destination $outputPath -Force
Remove-Item -LiteralPath $tempRoot -Recurse -Force

Write-Output $outputPath
