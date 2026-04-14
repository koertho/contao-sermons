<?php

declare(strict_types=1);

namespace Koertho\SermonsBundle\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Contao\Image;
use Contao\StringUtil;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class SermonWizardListener
{
    public function __construct(
        private UrlGeneratorInterface $router,
    ) {
    }

    #[AsCallback(table: 'tl_sermon', target: 'fields.speakers.wizard')]
    public function speakersWizard(DataContainer $dc): string
    {
        return $this->renderManageWizard('tl_sermon_speaker', 'tl_sermon_speaker.manage');
    }

    #[AsCallback(table: 'tl_sermon', target: 'fields.series.wizard')]
    public function seriesWizard(DataContainer $dc): string
    {
        return $this->renderManageWizard('tl_sermon_series', 'tl_sermon_series.manage');
    }

    #[AsCallback(table: 'tl_sermon', target: 'fields.type.wizard')]
    public function typeWizard(DataContainer $dc): string
    {
        return $this->renderManageWizard('tl_sermon_type', 'tl_sermon_type.manage');
    }

    private function renderManageWizard(string $table, string $translationKey): string
    {
        $key = substr(strrchr($translationKey, '.'), 1) ?: 'manage';
        $title = (string) ($GLOBALS['TL_LANG'][$table][$key] ?? 'Verwalten');
        $href = $this->router->generate('contao_backend', [
            'do' => 'sermons',
            'table' => $table,
            'popup' => '1',
            'nb' => '1',
        ]);

        return sprintf(
            ' <a href="%s" onclick="Backend.openModalIframe({\'title\':\'%s\',\'url\':this.href});return false">%s</a>',
            StringUtil::specialcharsUrl($href),
            StringUtil::specialchars(str_replace("'", "\\'", $title)),
            Image::getHtml('edit.svg', $title),
        );
    }
}
