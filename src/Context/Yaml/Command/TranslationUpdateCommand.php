<?php

namespace Axioma\TranslationBundle\Context\Yaml\Command;

use Axioma\TranslationBundle\Context\Shared\Manager\TranslationManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * A command that copy translations from yml.source files to application translation files.
 */
class TranslationUpdateCommand extends Command
{
    private TranslationManagerInterface $translateManager;

    public function __construct(TranslationManagerInterface $translateManager)
    {
        parent::__construct();

        $this->translateManager = $translateManager;
    }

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
        $this->translateManager->dumpAllTranslations(
            function ($domain, $locale, $filename) use ($output): void {
                $output->text(
                    sprintf(
                        'Generating "<info>%s</info>" translation file for "<info>%s</info> -> %s"',
                        $locale,
                        $domain,
                        $filename
                    )
                );
            }
        );

        $output->newLine();
        $output->success('Success');
    }
}
