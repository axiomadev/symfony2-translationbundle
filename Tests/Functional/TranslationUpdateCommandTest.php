<?php

namespace Axioma\TranslationBundle\Tests\Functional;

use Axioma\TranslationBundle\Command\TranslationUpdateCommand;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Console\Input\ArgvInput;

class TranslationUpdateCommandTest extends BaseCommandTestCase
{
    public function testExtract()
    {
        $input = new ArgvInput(array(
            'app/console',
            'axioma:translation:update',
        ));

        $expectedOutput =
            'Extracting Translations for locale en'."\n"
           .'Keep old translations: No'."\n"
           .'Output-Path: '.$outputDir."\n"
           .'Directories: '.$inputDir."\n"
           .'Excluded Directories: Tests'."\n"
           .'Excluded Names: *Test.php, *TestCase.php'."\n"
           .'Output-Format: # whatever is present, if nothing then xliff #'."\n"
           .'Custom Extractors: # none #'."\n"
           .'============================================================'."\n"
           .'Loading catalogues from "'.$outputDir.'"'."\n"
           .'Extracting translation keys'."\n"
           .'Extracting messages from directory : '.$inputDir."\n"
           .'Writing translation file "'.$outputDir.'/messages.en.xliff".'."\n"
           .'done!'."\n"
        ;

        $this->getApp()->run($input, $output = new Output());
        $this->assertEquals($expectedOutput, $output->getContent());
    }
}