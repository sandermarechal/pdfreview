<?php

declare(strict_types=1);

namespace SanderMarechal\PdfReview;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

#[AsCommand(name: 'review')]
final class PdfReviewCommand extends Command
{
    private static $choices = [
        'k1' => 'klarinet 1',
        'k2' => 'klarinet 2',
        't1' => 'trompet 1',
        't2' => 'trompet 2',
        't3' => 'trompet 3',
        'c1' => 'cornet 1',
        'c2' => 'cornet 2',
        'c3' => 'cornet 3',
        'as1' => 'alt sax 1',
        'as2' => 'alt sax 2',
        'ts1' => 'tenor sax 1',
        'ts2' => 'tenor sax 2',
        'b1' => 'bariton 1',
        'b2' => 'bariton 2',
        'b3' => 'bariton 3',
        'r1' => 'trombone 1',
        'r2' => 'trombone 2',
        'r3' => 'trombone 3',
        'bb' => 'bas',
        'be' => 'bas es',
    ];

    public function __invoke(InputInterface $input, OutputInterface $output, SymfonyStyle $io): int
    {
        if (!$output instanceof ConsoleOutputInterface) {
            throw new \LogicException('This command accepts only an instance of "ConsoleOutputInterface".');
        }

        $fs = new Filesystem();
        $tmp = $fs->tempnam('/tmp', 'pdfreview_', '.pdf');
        $files = glob('* - *.pdf');
        $helper = new QuestionHelper();

        if (count($files) === 0) {
            $output->writeln('<error>No PDFs found in pattern "* - *.pdf"</>');
            return Command::FAILURE;
        }

        $fs->copy($files[0], $tmp, true);

        $viewer = new Process(['evince', $tmp]);
        $viewer->start();

        foreach ($files as $file) {
            $fs->copy($file, $tmp, true);

            if (!preg_match('/^(?<prefix>.* - )(?<suffix>.*)\.pdf$/', $file, $match)) {
                continue;
            }

            $default = array_search($match['suffix'], self::$choices) ?: 's';
            $answer = $io->choice($file . ':', self::$choices + [
                'o' => 'Other',
                's' => 'Skip',
                'q' => 'Quit',
            ], $default);

            if ($answer === 's') {
                continue;
            }

            if ($answer === 'q') {
                break;
            }

            if ($answer === 'o') {
                $suffix = $io->ask('Instrument?');
            } else {
                $suffix = self::$choices[$answer] ?? null;
            }

            if ($suffix && $suffix !== $match['suffix']) {
                $target = $match['prefix'] . $suffix . '.pdf';

                if ($fs->exists($target)) {
                    if (!$io->confirm($target . ' already exists. Overwrite?')) {
                        continue;
                    }
                }

                $fs->rename($file, $target, true);
            }
        }

        $viewer->stop();
        $fs->remove($tmp);

        return Command::SUCCESS;
    }
}
