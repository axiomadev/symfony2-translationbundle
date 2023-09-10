<?php

namespace Axioma\TranslationBundle\Command;

use Axioma\TranslationBundle\Manager\TranslationManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\ContainerAwareInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * A command that copy translations from yml.source files to application translation files.
 */
class TranslationUpdateCommand extends Command implements ContainerAwareInterface
{
    /** @var TranslationManagerInterface */
    private $translateManager;
    /** @var ContainerInterface */
    private $container;

    /**
     * TranslationUpdateCommand constructor.
     * @param TranslationRequestListener $translateManager
     */
    public function __construct(TranslationManagerInterface $translateManager)
    {
        parent::__construct();
        $this->translateManager = $translateManager;
    }

    public function setContainer(ContainerInterface $container = null)
    {
        $this->container = $container;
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
