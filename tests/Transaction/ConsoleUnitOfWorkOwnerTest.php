<?php

declare(strict_types=1);

namespace CoolMS\Core\Bundle\Tests\Transaction;

use CoolMS\Core\Bundle\Transaction\ConsoleUnitOfWorkOwner;
use CoolMS\Core\Transaction\UnitOfWorkException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\Console\Event\ConsoleErrorEvent;
use Symfony\Component\Console\Event\ConsoleTerminateEvent;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

#[CoversClass(ConsoleUnitOfWorkOwner::class)]
final class ConsoleUnitOfWorkOwnerTest extends TestCase
{
    private RecordingUnitOfWork $unit;

    #[Test]
    public function exitZeroCommits(): void
    {
        self::assertSame(0, $this->runCommand('app:work', 0));
        self::assertSame(['begin', 'commit'], $this->unit->calls);
    }

    #[Test]
    public function anyOtherExitCodeDiscards(): void
    {
        self::assertSame(113, $this->runCommand('app:work', 113));
        self::assertSame(['begin', 'discard'], $this->unit->calls);
    }

    #[Test]
    public function anErrorDiscards(): void
    {
        $this->runCommand('app:work', 0, new RuntimeException('failed'));

        self::assertSame(['begin', 'discard'], $this->unit->calls);
    }

    #[Test]
    public function aFailedCommitExitsNonZero(): void
    {
        $this->unit->failCommit = true;

        self::assertSame(1, $this->runCommand('app:work', 0));
    }

    #[Test]
    public function anUnscopedCommandIsNotOneUnit(): void
    {
        $this->runCommand('messenger:consume', 0);

        self::assertSame([], $this->unit->calls);
    }

    #[Test]
    public function aCommandRunFromInsideAnotherBelongsToTheOuterUnit(): void
    {
        $owner = $this->owner();
        $outer = $this->start($owner, 'app:act');
        $inner = $this->start($owner, 'app:dry-run');
        $this->finish($owner, $inner, 0);
        self::assertSame(['begin'], $this->unit->calls, 'the inner command neither opens nor decides a unit');
        self::assertSame(0, $this->finish($owner, $outer, 0));
        self::assertSame(['begin', 'commit'], $this->unit->calls);
    }

    #[Test]
    public function theOuterCommandDecidesByItsOwnExitCode(): void
    {
        $owner = $this->owner();
        $outer = $this->start($owner, 'app:act');
        $inner = $this->start($owner, 'app:dry-run');
        $owner->failed(new ConsoleErrorEvent($inner[1], $inner[2], new RuntimeException('inner'), $inner[0]));
        $this->finish($owner, $inner, 1);
        $this->finish($owner, $outer, 0);
        self::assertSame(['begin', 'commit'], $this->unit->calls, 'an inner failure the outer command handled');

        $this->unit->calls = [];
        $outer = $this->start($owner, 'app:act');
        $this->finish($owner, $this->start($owner, 'app:dry-run'), 0);
        $this->finish($owner, $outer, 3);
        self::assertSame(['begin', 'discard'], $this->unit->calls, 'the outer command failing discards it all');
    }

    #[Test]
    public function anUnscopedCommandInsideAScopedOneDecidesNothing(): void
    {
        $owner = $this->owner();
        $outer = $this->start($owner, 'app:act');
        $inner = $this->start($owner, 'messenger:consume');
        $owner->failed(new ConsoleErrorEvent($inner[1], $inner[2], new RuntimeException('inner'), $inner[0]));
        $this->finish($owner, $inner, 1);
        self::assertSame(['begin'], $this->unit->calls);
        $this->finish($owner, $outer, 0);
        self::assertSame(['begin', 'commit'], $this->unit->calls);
    }

    #[Test]
    public function theNextCommandOpensItsOwnUnit(): void
    {
        $owner = $this->owner();
        $first = $this->start($owner, 'app:act');
        $this->finish($owner, $this->start($owner, 'app:dry-run'), 0);
        $this->finish($owner, $first, 0);
        $this->finish($owner, $this->start($owner, 'app:act'), 5);
        self::assertSame(['begin', 'commit', 'begin', 'discard'], $this->unit->calls);
    }

    #[Test]
    public function aCommandRefusedInsideAnotherOwnersUnitLeavesTheNextOneItsOwn(): void
    {
        $owner = $this->owner();
        $this->unit->begin();
        try {
            $this->start($owner, 'app:act');
            self::fail('a unit has one owner');
        } catch (UnitOfWorkException) {
        }
        $this->finish($owner, [new Command('app:act'), new ArrayInput([]), new NullOutput()], 1);
        self::assertSame(['begin'], $this->unit->calls, 'the refused command decides nothing for the other owner');
        $this->unit->commit();

        $this->finish($owner, $this->start($owner, 'app:act'), 0);
        self::assertSame(['begin', 'commit', 'begin', 'commit'], $this->unit->calls);
    }

    protected function setUp(): void
    {
        $this->unit = new RecordingUnitOfWork();
    }

    private function owner(): ConsoleUnitOfWorkOwner
    {
        return new ConsoleUnitOfWorkOwner(true, $this->unit, ['messenger:consume'], new NullLogger());
    }

    /** @return array{Command, ArrayInput, NullOutput} */
    private function start(ConsoleUnitOfWorkOwner $owner, string $name): array
    {
        $run = [new Command($name), new ArrayInput([]), new NullOutput()];
        $owner->open(new ConsoleCommandEvent(...$run));

        return $run;
    }

    /** @param array{Command, ArrayInput, NullOutput} $run */
    private function finish(ConsoleUnitOfWorkOwner $owner, array $run, int $exitCode): int
    {
        $terminate = new ConsoleTerminateEvent($run[0], $run[1], $run[2], $exitCode);
        $owner->decide($terminate);

        return $terminate->getExitCode();
    }

    private function runCommand(string $name, int $exitCode, ?RuntimeException $error = null): int
    {
        $owner = new ConsoleUnitOfWorkOwner(true, $this->unit, ['messenger:consume'], new NullLogger());
        $command = new Command($name);
        $input = new ArrayInput([]);
        $output = new NullOutput();
        $owner->open(new ConsoleCommandEvent($command, $input, $output));
        if (null !== $error) {
            $owner->failed(new ConsoleErrorEvent($input, $output, $error, $command));
        }
        $terminate = new ConsoleTerminateEvent($command, $input, $output, $exitCode);
        $owner->decide($terminate);

        return $terminate->getExitCode();
    }
}
