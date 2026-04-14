<?php

declare(strict_types=1);

namespace Koertho\SermonsBundle\Command;

use Koertho\SermonsBundle\Contao\SermonVisibility;
use Koertho\SermonsBundle\Import\ImportOptions;
use Koertho\SermonsBundle\Import\WordpressWxrImporter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\ParameterBag\ContainerBagInterface;

#[AsCommand(
    name: 'koertho:sermons:import-wordpress',
    description: 'Importiert Predigten aus einem WordPress Sermon-Manager WXR-Export.',
)]
final class ImportWordpressSermonsCommand extends Command
{
    public function __construct(
        private readonly WordpressWxrImporter $importer,
        private readonly ContainerBagInterface $parameterBag,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this
            ->addArgument('file', InputArgument::REQUIRED, 'Pfad zur WordPress WXR/XML-Datei.')
            ->addOption('reset', null, InputOption::VALUE_NONE, 'Löscht vor dem Import alle Predigten, Sprecher, Serien und Arten.')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Prüft den Import, ohne Daten zu schreiben.')
            ->addOption('no-media', null, InputOption::VALUE_NONE, 'Importiert keine Dateien und Bilder.')
            ->addOption('audio-dir', null, InputOption::VALUE_REQUIRED, 'Zielordner für Audio-Dateien.', 'sermons/audio')
            ->addOption('video-dir', null, InputOption::VALUE_REQUIRED, 'Zielordner für Video-Dateien.', 'sermons/video')
            ->addOption('attachment-dir', null, InputOption::VALUE_REQUIRED, 'Zielordner für Anhänge.', 'sermons/attachments')
            ->addOption('image-dir', null, InputOption::VALUE_REQUIRED, 'Zielordner für Bilder.', 'sermons/images')
        ;
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $options = new ImportOptions(
            reset: (bool) $input->getOption('reset'),
            dryRun: (bool) $input->getOption('dry-run'),
            importMedia: !(bool) $input->getOption('no-media'),
            audioDir: (string) $input->getOption('audio-dir'),
            videoDir: (string) $input->getOption('video-dir'),
            attachmentDir: (string) $input->getOption('attachment-dir'),
            imageDir: (string) $input->getOption('image-dir'),
            defaultVisibility: SermonVisibility::tryFrom((string) $this->parameterBag->get('koertho_sermons.default_visibility')) ?? SermonVisibility::public,
        );

        $io->title('WordPress Sermon-Manager Import');
        $io->definitionList(
            ['Datei' => (string) $input->getArgument('file')],
            ['Reset vor Import' => $options->reset ? 'ja' : 'nein'],
            ['Medien importieren' => $options->importMedia ? 'ja' : 'nein'],
            ['Dry-Run' => $options->dryRun ? 'ja' : 'nein'],
        );

        $summary = $this->importer->import((string) $input->getArgument('file'), $options, $io);

        $io->success('Import abgeschlossen.');
        $io->table(
            ['Bereich', 'Anzahl'],
            [
                ['Predigten', (string) $summary['sermons']],
                ['Sprecher', (string) $summary['speakers']],
                ['Serien', (string) $summary['series']],
                ['Arten', (string) $summary['types']],
                ['Warnungen', (string) $summary['warnings']],
            ],
        );

        return Command::SUCCESS;
    }
}
