<?php

declare(strict_types=1);

namespace PhpMonorepoSplitter\Console;

use Symfony\Component\Console\Application as BaseApplication;
use Symfony\Component\Console\Command\Command;
use PhpMonorepoSplitter\Console\Commands\SplitCommand;
use PhpMonorepoSplitter\Console\Commands\PushCommand;
use PhpMonorepoSplitter\Console\Commands\TagCommand;
use PhpMonorepoSplitter\Console\Commands\ConfigCommand;
use PhpMonorepoSplitter\Console\Commands\ValidateCommand;

class Application extends BaseApplication
{
    public function __construct()
    {
        parent::__construct('PHP Monorepo Splitter', '1.0.0');
        
        $this->add(new SplitCommand());
        $this->add(new PushCommand());
        $this->add(new TagCommand());
        $this->add(new ConfigCommand());
        $this->add(new ValidateCommand());
    }
}
