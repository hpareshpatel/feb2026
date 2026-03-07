<?php

declare(strict_types=1);

namespace App;

use PhpOffice\PhpPresentation\PhpPresentation;
use PhpOffice\PhpPresentation\IOFactory;

final class ManagedContentPptGenerator
{
    /**
     * @param array<string, mixed> $managedContent
     */
    public function generate(array $managedContent, string $outputPath): void
    {
        $presentation = new PhpPresentation();

        // Remove the default empty slide so output is fully driven by managed content.
        $presentation->removeSlideByIndex(0);

        $titleSlide = $presentation->createSlide();
        $this->addTitleAndSubtitle(
            $titleSlide,
            (string)($managedContent['title'] ?? 'Untitled presentation'),
            (string)($managedContent['subtitle'] ?? 'Generated from managed content')
        );

        foreach (($managedContent['sections'] ?? []) as $section) {
            $slide = $presentation->createSlide();
            $this->addSectionSlide($slide, $section);
        }

        $writer = IOFactory::createWriter($presentation, 'PowerPoint2007');
        $writer->save($outputPath);
    }

    private function addTitleAndSubtitle($slide, string $title, string $subtitle): void
    {
        $titleShape = $slide->createRichTextShape()
            ->setHeight(120)
            ->setWidth(860)
            ->setOffsetX(50)
            ->setOffsetY(130);

        $titleRun = $titleShape->createTextRun($title);
        $titleRun->getFont()->setBold(true)->setSize(42);

        $subtitleShape = $slide->createRichTextShape()
            ->setHeight(80)
            ->setWidth(860)
            ->setOffsetX(50)
            ->setOffsetY(280);

        $subtitleRun = $subtitleShape->createTextRun($subtitle);
        $subtitleRun->getFont()->setSize(24);
    }

    /**
     * @param array<string, mixed> $section
     */
    private function addSectionSlide($slide, array $section): void
    {
        $heading = (string)($section['heading'] ?? 'Section');
        $points = $section['points'] ?? [];

        $headingShape = $slide->createRichTextShape()
            ->setHeight(80)
            ->setWidth(860)
            ->setOffsetX(40)
            ->setOffsetY(35);

        $headingRun = $headingShape->createTextRun($heading);
        $headingRun->getFont()->setBold(true)->setSize(34);

        $bulletShape = $slide->createRichTextShape()
            ->setHeight(420)
            ->setWidth(860)
            ->setOffsetX(55)
            ->setOffsetY(140);

        foreach ($points as $index => $point) {
            $line = $bulletShape->createParagraph();
            $line->getAlignment()->setMarginLeft(20);

            $bulletRun = $line->createTextRun('• ' . (string)$point);
            $bulletRun->getFont()->setSize(24);

            if ($index < count($points) - 1) {
                $bulletShape->createBreak();
            }
        }
    }
}
