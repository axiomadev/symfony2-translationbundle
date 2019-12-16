<?php

namespace Axioma\TranslationBundle\Command;

use Symfony\Bundle\FrameworkBundle\Command\ContainerAwareCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * A command that copy translations from yml.source files to application translation files.
 */
class TranslationUpdateCommand extends ContainerAwareCommand
{
    /**
     * {@inheritdoc}
     */
    protected function configure()
    {
        $this
            ->setName('axioma:translation:update')
            ->setDescription('A command that copy translations from yml.source files to application translation files');
    }

    /**
     * {@inheritdoc}
     */
    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $output = new SymfonyStyle($input, $output);
        $service = $this->getContainer()->get('axioma.listener.translations');

        $service->dumpAllTranslations(
            function ($catalogue, $locale, $filename) use ($output) {
                $output->text(
                    sprintf(
                        'Generating "<info>%s</info>" translation file for "<info>%s</info> -> %s"',
                        $locale,
                        $catalogue,
                        $filename
                    )
                );
            }
        );

        $output->newLine();
        $output->success('Success');
    }
}
